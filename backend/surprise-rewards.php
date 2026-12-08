<?php

declare(strict_types=1);

const SURPRISE_ELIGIBILITY = "b.user_id = ? AND b.total > 0 AND b.status = 'confirmed'
    AND EXISTS (SELECT 1 FROM tour_payments t WHERE t.booking_id = b.id AND t.status = 'succeeded')
    AND EXISTS (SELECT 1 FROM braintree_payments m WHERE m.user_id = b.user_id
        AND m.status = 'succeeded' AND m.created_at <= b.created_at AND m.expires_at > b.created_at)";

function surpriseRewards(int $userId): array
{
    return query(
        'SELECT b.id, p.title, r.reward_booking_id, prize.title AS prize_title,
                prize.days AS prize_days, d.name AS prize_destination, d.image_url AS prize_image
         FROM bookings b JOIN tour_packages p ON p.id = b.package_id
         LEFT JOIN surprise_rewards r ON r.source_booking_id = b.id
         LEFT JOIN tour_packages prize ON prize.id = r.prize_package_id
         LEFT JOIN destinations d ON d.id = prize.destination_id
         WHERE ' . SURPRISE_ELIGIBILITY . ' ORDER BY b.id DESC',
        [$userId]
    )->fetchAll();
}

function pendingSurpriseCount(int $userId): int
{
    return (int) query(
        'SELECT COUNT(*) FROM bookings b LEFT JOIN surprise_rewards r ON r.source_booking_id = b.id
         WHERE ' . SURPRISE_ELIGIBILITY . ' AND r.reward_booking_id IS NULL',
        [$userId]
    )->fetchColumn();
}

function claimSurprise(int $userId, int $sourceId, bool $reserve, array $input): int
{
    return transaction(static function () use ($userId, $sourceId, $reserve, $input): int {
        if (!proExpiry($userId)) {
            throw new DomainException('An active Pro membership is required to claim a surprise trip.');
        }
        $source = query('SELECT b.package_id FROM bookings b WHERE b.id = ? AND ' . SURPRISE_ELIGIBILITY . ' FOR UPDATE',
            [$sourceId, $userId])->fetch();
        if (!$source) {
            throw new DomainException('This booking does not qualify for a free surprise trip.');
        }
        $reward = query('SELECT * FROM surprise_rewards WHERE source_booking_id = ?', [$sourceId])->fetch();
        if (!$reserve) {
            if (!$reward) {
                $choices = query(
                    'SELECT p.id FROM tour_packages p JOIN surprise_destinations s ON s.destination_id = p.destination_id
                     WHERE p.active = 1 AND p.destination_id <> (SELECT destination_id FROM tour_packages WHERE id = ?)',
                    [$source['package_id']]
                )->fetchAll(PDO::FETCH_COLUMN);
                if (!$choices) {
                    throw new DomainException('There are currently no other surprise trips available.');
                }
                query('INSERT INTO surprise_rewards (source_booking_id, prize_package_id) VALUES (?, ?)',
                    [$sourceId, $choices[random_int(0, count($choices) - 1)]]);
            }
            return $sourceId;
        }
        if (!$reward) {
            throw new DomainException('Spin the wheel to reveal your trip first.');
        }
        if ($reward['reward_booking_id']) {
            return (int) $reward['reward_booking_id'];
        }
        [$departure] = readBookingDetails(['departure' => field($input, 'departure'), 'travelers' => '1']);
        $saved = query(
            'INSERT INTO bookings (user_id, package_id, departure, travelers, total, request_token)
             SELECT ?, id, ?, 1, 0, ? FROM tour_packages WHERE id = ? AND active = 1',
            [$userId, $departure, hash('sha256', 'surprise-reward:' . $sourceId), $reward['prize_package_id']]
        );
        if (!$saved->rowCount()) {
            throw new DomainException('This reward package is currently unavailable. Contact your travel agent.');
        }
        $bookingId = (int) db()->lastInsertId();
        recordBookingEvent($bookingId, $userId, 'requested');
        query('UPDATE surprise_rewards SET reward_booking_id = ? WHERE source_booking_id = ?', [$bookingId, $sourceId]);
        return $bookingId;
    });
}
