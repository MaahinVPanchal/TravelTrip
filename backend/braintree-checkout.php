<?php

declare(strict_types=1);

function braintreeConfig(): array
{
    $file = __DIR__ . '/config.local.php';
    $config = require is_file($file) ? $file : __DIR__ . '/config.example.php';
    return $config['braintree'] ?? [];
}

function braintreeOffer(array $config, array $plan): array
{
    $currency = $config['currency'] ?? 'INR';
    $amount = ($config['amount'] ?? '') ?: ($currency === 'INR' ? $plan['fee'] . '.00' : '');
    if (!preg_match('/\A[A-Z]{3}\z/', $currency) || !preg_match('/\A[1-9][0-9]{0,7}\.[0-9]{2}\z/', $amount)) {
        throw new DomainException('Set a valid sandbox checkout currency and amount.');
    }
    return ['amount' => $amount, 'currency' => $currency];
}

function braintreeGateway(array $config): Braintree\Gateway
{
    $autoload = __DIR__ . '/vendor/autoload.php';
    if (!is_file($autoload)) {
        throw new DomainException('The Braintree PHP SDK is missing from this server.');
    }
    if (empty($config['merchant_id']) || empty($config['public_key']) || empty($config['private_key'])) {
        throw new DomainException('Braintree Sandbox API credentials are missing.');
    }
    require_once $autoload;
    return new Braintree\Gateway([
        'environment' => 'sandbox',
        'merchantId' => $config['merchant_id'],
        'publicKey' => $config['public_key'],
        'privateKey' => $config['private_key'],
    ]);
}

function tourPaymentRecord(int $bookingId): ?array
{
    return query("SELECT reference, transaction_id, amount, currency, status FROM tour_payments WHERE booking_id = ?
                  ORDER BY FIELD(status, 'succeeded', 'processing', 'failed'), created_at DESC, reference DESC LIMIT 1",
        [$bookingId])->fetch() ?: null;
}

function payableTour(int $bookingId, int $userId, bool $lock = false): array
{
    $booking = query(
        "SELECT b.id, b.total, b.departure, b.travelers, p.title FROM bookings b JOIN tour_packages p ON p.id = b.package_id
         WHERE b.id = ? AND b.user_id = ? AND b.status = 'confirmed' AND b.total > 0 AND b.departure > ?"
        . ($lock ? ' FOR UPDATE' : ''),
        [$bookingId, $userId, date('Y-m-d')]
    )->fetch();
    if (!$booking) {
        throw new DomainException('Only the owner can pay for an approved upcoming tour booking.');
    }
    return $booking;
}

function tourOffer(array $config, int $total): array
{
    $currency = $config['currency'] ?? 'INR';
    if ($currency === 'INR') {
        return ['amount' => $total . '.00', 'currency' => $currency];
    }
    $rate = (int) ($config['tour_usd_inr_per_dollar'] ?? 100);
    if ($currency !== 'USD' || $rate < 1) {
        throw new DomainException('Configure an INR or USD sandbox processing account for tour payments.');
    }
    $amount = number_format($total / $rate, 2, '.', '');
    if ($amount === '0.00') {
        throw new DomainException('The converted tour price is below the sandbox payment minimum.');
    }
    return ['amount' => $amount, 'currency' => 'USD', 'tourRate' => $rate];
}

function checkoutSession(int $userId, array $config, array $plan, ?array $booking = null): array
{
    $bookingId = (int) ($booking['id'] ?? 0);
    $offer = $booking ? tourOffer($config, (int) $booking['total']) : braintreeOffer($config, $plan);
    $tourPayment = $booking ? tourPaymentRecord($bookingId) : null;
    if (($tourPayment['status'] ?? '') === 'succeeded') {
        throw new DomainException('This tour booking is already paid.');
    }
    $pending = $booking
        ? (($tourPayment['status'] ?? '') === 'processing' ? $tourPayment['reference'] : null)
        : query("SELECT reference FROM braintree_payments WHERE user_id = ? AND status = 'processing'", [$userId])->fetchColumn();
    if ($pending) {
        throw new DomainException('A payment is awaiting confirmation. Check the sandbox dashboard for order ' . $pending . '.');
    }
    try {
        $gateway = braintreeGateway($config);
        $accountId = $config['merchant_account_id'] ?? '';
        if ($accountId !== '') {
            $account = $gateway->merchantAccount()->find($accountId);
            if ($account->currencyIsoCode !== $offer['currency']) {
                throw new DomainException('The selected Braintree merchant account uses a different currency.');
            }
        } else {
            foreach ($gateway->merchantAccount()->all() as $account) {
                if ($account->currencyIsoCode === $offer['currency'] && $account->status === 'active') {
                    $accountId = $account->id;
                    if ($account->default) {
                        break;
                    }
                }
            }
            if ($accountId === '') {
                throw new DomainException('Braintree Sandbox has no active merchant account for ' . $offer['currency'] . '.');
            }
        }
        $authorization = $gateway->clientToken()->generate(['merchantAccountId' => $accountId]);
    } catch (Braintree\Exception\Connection | Braintree\Exception\Timeout $exception) {
        throw new DomainException('This PHP server could not connect to Braintree Sandbox.');
    } catch (Braintree\Exception $exception) {
        throw new DomainException('Braintree Sandbox could not initialize checkout.');
    }
    $_SESSION['braintree_checkout'] = $offer + [
        'reference' => bin2hex(random_bytes(16)), 'account' => $accountId,
        'configured_account' => $config['merchant_account_id'] ?? '',
        'duration' => (int) ($plan['duration_days'] ?? 0), 'booking_id' => $bookingId,
        'booking_total' => (int) ($booking['total'] ?? 0),
    ];
    return $_SESSION['braintree_checkout'] + ['authorization' => $authorization, 'paypal' => !empty($config['paypal'])];
}

function completeCheckout(int $userId, array $config, array $input, int $bookingId): void
{
    $checkout = $_SESSION['braintree_checkout'] ?? [];
    $nonce = field($input, 'payment_nonce');
    $reference = field($input, 'payment_reference');
    if (($checkout['booking_id'] ?? null) !== $bookingId || !hash_equals($checkout['reference'], $reference) || $nonce === '' || strlen($nonce) > 512
        || $checkout['configured_account'] !== ($config['merchant_account_id'] ?? '')) {
        throw new DomainException('Open checkout again and choose a payment method.');
    }
    $gateway = braintreeGateway($config);
    transaction(static function () use ($userId, $reference, $checkout, $bookingId): void {
        if ($bookingId) {
            $booking = payableTour($bookingId, $userId, true);
            $payment = tourPaymentRecord($bookingId);
            if ((int) $booking['total'] !== $checkout['booking_total']
                || in_array($payment['status'] ?? '', ['processing', 'succeeded'], true)) {
                throw new DomainException('This tour already has a payment or its price changed. Reload the booking.');
            }
            query('INSERT INTO tour_payments (reference, booking_id, amount, currency) VALUES (?, ?, ?, ?)',
                [$reference, $bookingId, $checkout['amount'], $checkout['currency']]);
            return;
        }
        query('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId]);
        if (query("SELECT reference FROM braintree_payments WHERE user_id = ? AND status = 'processing'", [$userId])->fetchColumn()) {
            throw new DomainException('A previous payment is awaiting confirmation.');
        }
        query('INSERT INTO braintree_payments (reference, user_id, amount, currency) VALUES (?, ?, ?, ?)',
            [$reference, $userId, $checkout['amount'], $checkout['currency']]);
    });
    unset($_SESSION['braintree_checkout']);

    try {
        $result = $gateway->transaction()->sale([
            'amount' => $checkout['amount'],
            'merchantAccountId' => $checkout['account'],
            'paymentMethodNonce' => $nonce,
            'orderId' => $reference,
            'options' => ['submitForSettlement' => true],
        ]);
    } catch (Braintree\Exception $exception) {
        throw new DomainException('Braintree did not confirm the result. Check the sandbox dashboard for order ' . $reference . '.');
    }

    $payment = $result->transaction ?? null;
    $verified = $result->success && $payment && $payment->id
        && $payment->orderId === $reference && $payment->currencyIsoCode === $checkout['currency']
        && $payment->amount === $checkout['amount']
        && in_array($payment->status, ['submitted_for_settlement', 'settling', 'settled', 'settlement_pending'], true);
    if ($result->success && !$verified) {
        throw new DomainException('Payment needs review. Check the sandbox dashboard for order ' . $reference . '.');
    }
    transaction(static function () use ($userId, $reference, $checkout, $payment, $verified, $bookingId): void {
        if ($bookingId) {
            query('UPDATE tour_payments SET transaction_id = ?, status = ? WHERE reference = ?',
                [$payment->id ?? null, $verified ? 'succeeded' : 'failed', $reference]);
            return;
        }
        query('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId]);
        $expiry = $verified ? (new DateTimeImmutable(proExpiry($userId) ?? 'now'))
            ->modify('+' . $checkout['duration'] . ' days')->format('Y-m-d H:i:s') : null;
        query('UPDATE braintree_payments SET transaction_id = ?, status = ?, expires_at = ? WHERE reference = ?',
            [$payment->id ?? null, $verified ? 'succeeded' : 'failed', $expiry, $reference]);
    });
    $_SESSION['flash'] = !$verified ? 'Braintree declined the test payment.'
        : ($bookingId ? 'Tour test payment approved.' : 'Braintree test payment approved. Pro is active.');
}
