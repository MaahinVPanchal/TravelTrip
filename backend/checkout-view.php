<section class="container section-space member-page">
    <a href="<?= e($id ? url('booking', ['id' => $id]) : url('membership')) ?>"><?= $id ? 'Back to booking' : 'Back to membership' ?></a>
    <header class="member-heading mt-3"><h1><?= $id ? 'Tour checkout' : 'Pro checkout' ?></h1></header>
    <?php if ($checkout): ?>
        <div class="member-checkout-grid">
        <aside class="surface member-plan member-plan-pro member-summary" aria-label="Order summary">
            <h2><?= e($checkoutBooking['title'] ?? 'Pro membership') ?></h2>
            <p class="member-price"><strong><?= e($checkout['currency'] . ' ' . $checkout['amount']) ?></strong><?php if (!$checkoutBooking): ?><span> / <?= e($checkout['duration']) ?> days</span><?php endif; ?></p>
            <?php if ($checkoutBooking): ?>
                <ul class="member-benefits">
                    <li>Departure <?= e($checkoutBooking['departure']) ?> · <?= e($checkoutBooking['travelers']) ?> traveler(s)</li>
                    <li>Tour total <?= money($checkoutBooking['total']) ?></li>
                    <?php if (isset($checkout['tourRate'])): ?><li>Sandbox conversion at ₹<?= e($checkout['tourRate']) ?> per USD</li><?php endif; ?>
                </ul>
            <?php else: ?>
                <ul class="member-benefits"><li>Surprise Destination</li><li>Travel-agent assistance</li><li>One-time sandbox payment</li></ul>
            <?php endif; ?>
        </aside>
        <form method="post" id="braintree-checkout" class="surface member-payment-form"
              data-authorization="<?= e($checkout['authorization']) ?>"
              data-amount="<?= e($checkout['amount']) ?>" data-currency="<?= e($checkout['currency']) ?>">
            <?php formFields('braintree-payment'); ?>
            <input type="hidden" name="payment_reference" value="<?= e($checkout['reference']) ?>">
            <input type="hidden" name="payment_nonce">
            <h2>Payment method</h2>
            <p class="text-secondary">Use a Braintree Sandbox test payment method.</p>
            <details open class="mb-3">
                <summary class="mb-3">Credit or debit card</summary>
                <div class="mb-3"><div class="form-label">Card number</div><div class="form-control" id="card-number" style="height:2.5rem"></div></div>
                <div class="row g-3 mb-3">
                    <div class="col"><div class="form-label">Expiry</div><div class="form-control" id="card-expiry" style="height:2.5rem"></div></div>
                    <div class="col"><div class="form-label">CVV</div><div class="form-control" id="card-cvv" style="height:2.5rem"></div></div>
                </div>
                <button class="btn btn-primary" id="pay-by-card" type="submit" disabled>Pay <?= e($checkout['currency'] . ' ' . $checkout['amount']) ?></button>
            </details>
            <?php if ($checkout['paypal']): ?>
                <button type="button" class="btn btn-outline-dark" id="pay-by-paypal" hidden>Pay with PayPal Sandbox</button>
                <p id="paypal-status" class="small mt-2" role="status"></p>
            <?php endif; ?>
            <p id="checkout-status" class="mt-3 mb-0" role="status">Loading payment fields…</p>
        </form>
        </div>
        <script defer src="https://js.braintreegateway.com/web/3.147.0/js/client.min.js"></script>
        <script defer src="https://js.braintreegateway.com/web/3.147.0/js/hosted-fields.min.js"></script>
        <?php if ($checkout['paypal']): ?>
            <script defer src="https://js.braintreegateway.com/web/3.147.0/js/paypal-checkout-v6.min.js"></script>
        <?php endif; ?>
        <script defer src="assets/checkout.js"></script>
    <?php endif; ?>
</section>
