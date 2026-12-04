<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Kolkata');

const TRIP_TYPES = ['Beach', 'Adventure', 'Culture', 'Nature'];
const PACKAGE_SELECT = 'SELECT p.*, d.name AS destination, d.region, d.latitude, d.longitude, d.image_url
    FROM tour_packages p JOIN destinations d ON d.id = p.destination_id';

function db(): PDO
{
    static $pdo;
    if ($pdo === null) {
        $config = require __DIR__ . (is_file(__DIR__ . '/config.local.php') ? '/config.local.php' : '/config.example.php');
        $pdo = new PDO($config['dsn'], $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function query(string $sql, array $parameters = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($parameters);
    return $statement;
}

function loginRetryAfter(string $address): int
{
    $now = time();
    $expires = $now + 600;
    $key = hash('sha256', $address);
    query('DELETE FROM login_attempts WHERE expires_at <= ?', [$now]);
    db()->beginTransaction();
    try {
        query(
            'INSERT INTO login_attempts (address_hash, attempts, expires_at) VALUES (?, 1, ?)
             ON DUPLICATE KEY UPDATE attempts = IF(expires_at <= ?, 1, LEAST(attempts + 1, 31)),
                 expires_at = IF(expires_at <= ?, ?, expires_at)',
            [$key, $expires, $now, $now, $expires]
        );
        $limit = query('SELECT attempts, expires_at FROM login_attempts WHERE address_hash = ?', [$key])->fetch();
        db()->commit();
    } catch (Throwable $exception) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $exception;
    }
    return $limit['attempts'] > 30 ? max(1, $limit['expires_at'] - time()) : 0;
}

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function field(array $input, string $key): string
{
    return is_string($input[$key] ?? null) ? trim($input[$key]) : '';
}

function integer(array $input, string $key, int $min, int $max): int
{
    $value = filter_var(field($input, $key), FILTER_VALIDATE_INT, [
        'options' => ['min_range' => $min, 'max_range' => $max],
    ]);
    if ($value === false) {
        throw new DomainException('Enter a valid value for ' . str_replace('_', ' ', $key) . '.');
    }
    return $value;
}

function url(string $page = 'home', array $parameters = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $parameters);
}

function redirect(string $page = 'home', array $parameters = []): never
{
    if (defined('TRAVELTRIP_JSON')) {
        jsonResponse(['redirect' => ['page' => $page] + $parameters]);
    }
    header('Location: ' . url($page, $parameters), true, 303);
    exit;
}

function requireUser(?array $user, bool $admin = false): void
{
    if (!$user) {
        redirect('login');
    }
    if ($admin && $user['role'] !== 'admin') {
        if (defined('TRAVELTRIP_JSON')) {
            jsonResponse(['error' => 'Administrator access is required.'], 403);
        }
        http_response_code(403);
        exit('Administrator access is required.');
    }
}

function jsonResponse(array $payload, ?int $status = null): never
{
    if ($status !== null) {
        http_response_code($status);
    }
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    exit;
}

function activePackage(int $id): array
{
    $package = query(PACKAGE_SELECT . ' WHERE p.id = ? AND p.active = 1', [$id])->fetch();
    if (!$package) {
        throw new DomainException('This package is currently unavailable.');
    }
    return $package;
}

function packingItems(array $package, string $conditions): array
{
    $items = [
        'id' => 'Photo ID and booking details',
        'medication' => 'Personal medication',
        'charger' => 'Phone charger and power bank',
        'water' => 'Reusable water bottle',
        'clothes' => 'Clothes for ' . $package['days'] . ' days',
    ];
    $items += match ($package['trip_type']) {
        'Beach' => ['swim' => 'Swimwear and beach towel', 'sun' => 'Sunscreen and sunglasses'],
        'Adventure' => ['boots' => 'Trail shoes and a daypack', 'kit' => 'Basic first-aid kit'],
        'Culture' => ['shoes' => 'Comfortable walking shoes', 'cover' => 'Clothing that covers shoulders and knees'],
        'Nature' => ['repellent' => 'Insect repellent', 'binoculars' => 'Binoculars'],
    };
    return $items + match ($conditions) {
        'cold' => ['layers' => 'Warm layers and a hat'],
        'rain' => ['raincoat' => 'Rain jacket and waterproof bag'],
        'hot' => ['sun' => 'Sunscreen and sunglasses', 'hat' => 'Lightweight hat'],
        default => [],
    };
}

function money(int|string $value): string
{
    return '₹' . number_format((int) $value);
}
