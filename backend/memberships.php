<?php

declare(strict_types=1);

const ASSISTANCE_TOPICS = ['booking' => 'Booking', 'services' => 'Services', 'surprise' => 'Surprise Destination'];

function proExpiry(int $userId): ?string
{
    return query(
        "SELECT MAX(expires_at) FROM braintree_payments
         WHERE user_id = ? AND status = 'succeeded' AND expires_at > ?",
        [$userId, date('Y-m-d H:i:s')]
    )->fetchColumn() ?: null;
}

function createAgent(array $input): void
{
    $name = field($input, 'name');
    $email = strtolower(field($input, 'email'));
    $password = is_string($input['password'] ?? null) ? $input['password'] : '';
    if ($name === '' || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254
        || strlen($password) < 10 || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new DomainException('Enter a name, valid email, and password of 10–72 bytes.');
    }
    try {
        query("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'agent')",
            [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
    } catch (PDOException $exception) {
        if ($exception->getCode() !== '23000') {
            throw $exception;
        }
        throw new DomainException('An account already uses that email address.');
    }
}

function assistanceRequests(array $user): array
{
    [$where, $parameters] = match ($user['role']) {
        'admin' => ['', []],
        'agent' => ['WHERE r.agent_id = ?', [$user['id']]],
        default => ['WHERE r.user_id = ?', [$user['id']]],
    };
    return query(
        "SELECT r.id, r.agent_id, r.booking_id, r.topic, r.details, r.response, r.status, r.created_at,
                customer.name AS customer_name, agent.name AS agent_name
         FROM agent_requests r JOIN users customer ON customer.id = r.user_id
         LEFT JOIN users agent ON agent.id = r.agent_id
         $where ORDER BY r.status, r.id DESC", $parameters
    )->fetchAll();
}

function requestAssistance(array $user, array $input): void
{
    if ($user['role'] !== 'customer' || !proExpiry((int) $user['id'])) {
        throw new DomainException('An active Pro membership is required.');
    }
    $topic = field($input, 'topic');
    $details = field($input, 'details');
    $booking = field($input, 'booking') === '' ? null : integer($input, 'booking', 1, PHP_INT_MAX);
    if (!isset(ASSISTANCE_TOPICS[$topic]) || $details === '' || mb_strlen($details) > 2000) {
        throw new DomainException('Choose a topic and enter up to 2,000 characters.');
    }
    if ($booking && !query('SELECT id FROM bookings WHERE id = ? AND user_id = ?', [$booking, $user['id']])->fetch()) {
        throw new DomainException('Choose one of your bookings.');
    }
    query('INSERT INTO agent_requests (user_id, booking_id, topic, details) VALUES (?, ?, ?, ?)',
        [$user['id'], $booking, $topic, $details]);
}

function assignedBooking(int $bookingId, int $agentId): bool
{
    return (bool) query("SELECT id FROM agent_requests WHERE booking_id = ? AND agent_id = ? AND status = 'open'",
        [$bookingId, $agentId])->fetchColumn();
}
