<?php

declare(strict_types=1);

const BOOKING_STATUSES = ['pending', 'confirmed', 'declined', 'cancelled'];
const BOOKING_SELECT = 'SELECT b.id, b.user_id, b.departure, b.travelers, b.total, b.status,
    (SELECT t.status FROM tour_payments t WHERE t.booking_id = b.id
     ORDER BY FIELD(t.status, "succeeded", "processing", "failed"), t.created_at DESC LIMIT 1) AS payment_status,
    p.title, u.name, u.email FROM bookings b JOIN tour_packages p ON p.id = b.package_id
    JOIN users u ON u.id = b.user_id';

function transaction(callable $work): mixed
{
    $database = db();
    $database->beginTransaction();
    try {
        $result = $work();
        $database->commit();
        return $result;
    } catch (Throwable $exception) {
        if ($database->inTransaction()) {
            $database->rollBack();
        }
        throw $exception;
    }
}

function saveCustomer(int $id, array $input): int
{
    $name = field($input, 'name');
    $email = strtolower(field($input, 'email'));
    $phone = field($input, 'phone');
    $address = field($input, 'address');
    $password = $input['password'] ?? '';
    $confirmedEmail = field($input, 'email_confirmed') === '1';
    if ($name === '' || mb_strlen($name) > 100 || strlen($email) > 254
        || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($phone) > 40 || mb_strlen($address) > 500) {
        throw new DomainException('Enter a name and valid email, and keep the phone and address within their limits.');
    }
    if (!$id && (!is_string($password) || strlen($password) < 10 || strlen($password) > 72 || str_contains($password, "\0"))) {
        throw new DomainException('Enter an initial password of 10 to 72 bytes.');
    }
    try {
        return transaction(static function () use ($id, $name, $email, $phone, $address, $password, $confirmedEmail): int {
            $invalidateSession = 0;
            if ($id) {
                $current = query("SELECT email FROM users WHERE id = ? AND role = 'customer' FOR UPDATE", [$id])->fetch();
                if (!$current) {
                    throw new DomainException('Customer record is unavailable.');
                }
                $invalidateSession = (int) ($current['email'] !== $email);
                if ($invalidateSession && !$confirmedEmail) {
                    throw new DomainException('Confirm the new email address with the customer before saving.');
                }
                query('UPDATE users SET name = ?, email = ? WHERE id = ?', [$name, $email, $id]);
            } else {
                query('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)',
                    [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
                $id = (int) db()->lastInsertId();
            }
            query(
                'INSERT INTO customer_profiles (user_id, phone, address, session_version) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE phone = ?, address = ?, session_version = session_version + ?',
                [$id, $phone, $address, $invalidateSession, $phone, $address, $invalidateSession]
            );
            return $id;
        });
    } catch (PDOException $exception) {
        if ($exception->getCode() === '23000') {
            throw new DomainException('An account already uses that email address.');
        }
        throw $exception;
    }
}

function setCustomerActive(int $id, bool $active): void
{
    transaction(static function () use ($id, $active): void {
        $customer = query("SELECT id FROM users WHERE id = ? AND role = 'customer' FOR UPDATE", [$id])->fetch();
        if (!$customer) {
            throw new DomainException('Customer record is unavailable.');
        }
        query(
            'INSERT INTO customer_profiles (user_id, active, session_version) VALUES (?, ?, 1)
             ON DUPLICATE KEY UPDATE session_version = session_version + (active <> ?), active = ?',
            [$id, (int) $active, (int) $active, (int) $active]
        );
    });
}

function validCalendarDate(string $value): bool
{
    return preg_match('/\A[1-9]\d{3}-\d{2}-\d{2}\z/', $value)
        && checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4));
}

function readBookingDetails(array $input): array
{
    $departure = field($input, 'departure');
    if (!validCalendarDate($departure) || $departure < date('Y-m-d', strtotime('tomorrow'))
        || $departure > date('Y-m-d', strtotime('+2 years'))) {
        throw new DomainException('Choose a departure between tomorrow and two years from today.');
    }
    return [$departure, integer($input, 'travelers', 1, 20)];
}

function recordBookingEvent(int $booking, int $actor, string $action): void
{
    query(
        'INSERT INTO booking_events (booking_id, actor_id, action, status, departure, travelers, total)
         SELECT id, ?, ?, status, departure, travelers, total FROM bookings WHERE id = ?',
        [$actor, $action, $booking]
    );
}

function submitBooking(int $customerId, int $actorId, int $packageId, string $departure, int $travelers, string $requestKey): int
{
    $saved = query(
        'INSERT INTO bookings (user_id, package_id, departure, travelers, total, request_token)
         SELECT ?, id, ?, ?, price * ?, ? FROM tour_packages WHERE id = ? AND active = 1
         ON DUPLICATE KEY UPDATE request_token = bookings.request_token',
        [$customerId, $departure, $travelers, $travelers, $requestKey, $packageId]
    );
    if ($saved->rowCount()) {
        $booking = (int) db()->lastInsertId();
        recordBookingEvent($booking, $actorId, 'requested');
        return $booking;
    }
    $booking = query('SELECT id FROM bookings WHERE request_token = ?', [$requestKey])->fetchColumn();
    if (!$booking) {
        throw new DomainException('This package is currently unavailable.');
    }
    return (int) $booking;
}

function bookingOptions(array $booking, bool $admin): array
{
    $upcoming = $booking['departure'] > date('Y-m-d');
    $pending = $upcoming && $booking['status'] === 'pending';
    $approved = $upcoming && $booking['status'] === 'confirmed';
    $paymentLocked = in_array($booking['payment_status'] ?? '', ['processing', 'succeeded'], true);
    return ['canEdit' => $pending, 'canDecide' => $admin && $pending,
        'canCancel' => $pending || ($approved && !$paymentLocked),
        'canPay' => $approved && (int) $booking['total'] > 0 && !$paymentLocked];
}

function changeBooking(int $id, array $user, string $action, array $input): void
{
    $admin = $user['role'] === 'admin';
    if (in_array($action, ['confirmed', 'declined'], true)) {
        requireUser($user, true);
    }
    transaction(static function () use ($id, $user, $action, $input, $admin): void {
        $booking = query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$id])->fetch();
        $agent = $user['role'] === 'agent';
        if (!$booking || (!$admin && ($agent ? !query(
            "SELECT id FROM agent_requests WHERE booking_id = ? AND agent_id = ? AND status = 'open' FOR UPDATE",
            [$id, $user['id']]
        )->fetchColumn() : (int) $booking['user_id'] !== (int) $user['id']))) {
            throw new DomainException('Booking is unavailable.');
        }
        $options = bookingOptions($booking, $admin);
        if ($action === 'updated' && $options['canEdit']) {
            [$departure, $travelers] = readBookingDetails($input);
            $total = intdiv((int) $booking['total'], (int) $booking['travelers']) * $travelers;
            if ($departure === $booking['departure'] && $travelers === (int) $booking['travelers']) {
                return;
            }
            query('UPDATE bookings SET departure = ?, travelers = ?, total = ? WHERE id = ?',
                [$departure, $travelers, $total, $id]);
        } elseif (($action === 'cancelled' && $options['canCancel'])
            || (in_array($action, ['confirmed', 'declined'], true) && $options['canDecide'])) {
            if ($action === 'cancelled' && query(
                "SELECT reference FROM tour_payments WHERE booking_id = ? AND status IN ('processing','succeeded') FOR UPDATE", [$id]
            )->fetchColumn()) {
                throw new DomainException('This booking has a payment. Contact the administrator to arrange cancellation or a refund.');
            }
            if ($action === 'cancelled' && query(
                "SELECT child.id FROM surprise_rewards r JOIN bookings child ON child.id = r.reward_booking_id
                 WHERE r.source_booking_id = ? AND child.status IN ('pending', 'confirmed')
                 FOR UPDATE", [$id]
            )->fetchColumn()) {
                throw new DomainException('Cancel the linked complimentary booking before cancelling this trip.');
            }
            query('UPDATE bookings SET status = ? WHERE id = ?', [$action, $id]);
        } else {
            throw new DomainException('This booking no longer allows that change.');
        }
        recordBookingEvent($id, (int) $user['id'], $action);
    });
}

function bookingReport(string $from, string $to): array
{
    $clauses = [];
    $parameters = [];
    if (($from !== '' && !validCalendarDate($from)) || ($to !== '' && !validCalendarDate($to))
        || ($from !== '' && $to !== '' && $from > $to)) {
        throw new DomainException('Choose a valid departure date range.');
    }
    if ($from !== '') {
        $clauses[] = 'b.departure >= ?';
        $parameters[] = $from;
    }
    if ($to !== '') {
        $clauses[] = 'b.departure <= ?';
        $parameters[] = $to;
    }
    $where = $clauses ? ' WHERE ' . implode(' AND ', $clauses) : '';
    $summary = query(
        "SELECT COUNT(*) AS bookings, COUNT(DISTINCT CASE WHEN u.role = 'customer' THEN b.user_id END) AS customers,
         COALESCE(SUM(CASE WHEN b.status = 'confirmed' THEN b.total ELSE 0 END), 0) AS confirmed_value
         FROM bookings b JOIN users u ON u.id = b.user_id" . $where, $parameters
    )->fetch();
    $statuses = array_fill_keys(BOOKING_STATUSES, 0);
    $statuses = query('SELECT b.status, COUNT(*) FROM bookings b' . $where . ' GROUP BY b.status',
        $parameters)->fetchAll(PDO::FETCH_KEY_PAIR) + $statuses;
    $packages = query(
        "SELECT p.id, p.title, COUNT(*) AS bookings,
         COUNT(DISTINCT CASE WHEN u.role = 'customer' THEN b.user_id END) AS customers,
         COALESCE(SUM(CASE WHEN b.status = 'confirmed' THEN b.total ELSE 0 END), 0) AS confirmed_value
         FROM bookings b JOIN tour_packages p ON p.id = b.package_id JOIN users u ON u.id = b.user_id" . $where
        . ' GROUP BY p.id, p.title ORDER BY bookings DESC, p.title', $parameters
    )->fetchAll();
    $directory = query(
        "SELECT COUNT(*) AS customers, COALESCE(SUM(COALESCE(c.active, 1) = 0), 0) AS retired
         FROM users u LEFT JOIN customer_profiles c ON c.user_id = u.id WHERE u.role = 'customer'"
    )->fetch();
    return ['summary' => $summary, 'statuses' => $statuses, 'packages' => $packages, 'directory' => $directory];
}
