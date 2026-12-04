<?php

declare(strict_types=1);

require __DIR__ . '/app.php';
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

$now = time();
if (isset($_SESSION['user_id'])) {
    if ($now - ($_SESSION['last_activity'] ?? $now) >= 1800) {
        $_SESSION = ['flash' => 'Your session expired. Please sign in again.'];
        session_regenerate_id(true);
        redirect('login');
    } else {
        $_SESSION['last_activity'] = $now;
    }
}

$page = field($_GET, 'page') ?: 'home';
$id = (int) field($_GET, 'id');
$error = '';
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

try {
    $user = isset($_SESSION['user_id'])
        ? query('SELECT id, name, email, role FROM users WHERE id = ?', [$_SESSION['user_id']])->fetch() ?: null
        : null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf'], field($_POST, 'csrf'))) {
            if (defined('TRAVELTRIP_JSON')) {
                jsonResponse(['error' => 'Form expired. Reload the page and try again.'], 403);
            }
            http_response_code(403);
            exit('Form expired. Reload the page and try again.');
        }

        try {
            switch (field($_POST, 'action')) {
                case 'register':
                case 'login':
                    $register = field($_POST, 'action') === 'register';
                    $email = strtolower(field($_POST, 'email'));
                    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
                    if ($register) {
                        $name = field($_POST, 'name');
                        if (!$name || strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)
                            || strlen($email) > 254 || strlen($password) < 10 || strlen($password) > 72
                            || str_contains($password, "\0")) {
                            throw new DomainException('Enter a name, valid email and password of 10–72 bytes.');
                        }
                        try {
                            query('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)',
                                [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
                        } catch (PDOException $exception) {
                            if ($exception->getCode() !== '23000') {
                                throw $exception;
                            }
                            throw new DomainException('An account already uses that email address.');
                        }
                        $account = ['id' => db()->lastInsertId(), 'role' => 'customer'];
                    } else {
                        $retryAfter = loginRetryAfter($_SERVER['REMOTE_ADDR'] ?? '');
                        if ($retryAfter > 0) {
                            header('Retry-After: ' . $retryAfter);
                            $message = 'Too many sign-in attempts. Please try again in a few minutes.';
                            if (defined('TRAVELTRIP_JSON')) {
                                jsonResponse(['error' => $message], 429);
                            }
                            http_response_code(429);
                            $page = 'login';
                            $error = $message;
                            break;
                        }
                        $account = query('SELECT id, role, password_hash FROM users WHERE email = ?', [$email])->fetch();
                        if (!$account || strlen($password) > 72 || str_contains($password, "\0")
                            || !password_verify($password, $account['password_hash'])) {
                            throw new DomainException('Check your email and password and try again.');
                        }
                    }
                    session_regenerate_id(true);
                    $_SESSION = ['user_id' => $account['id'], 'last_activity' => $now];
                    $returnPage = field($_GET, 'return') === 'packing' ? 'packing' : 'package';
                    redirect($account['role'] === 'admin' ? 'admin' : ($id > 0 ? $returnPage : 'home'),
                        $id > 0 ? ['id' => $id] : []);

                case 'logout':
                    $_SESSION = [];
                    session_regenerate_id(true);
                    redirect();

                case 'customer-name':
                    requireUser($user, true);
                    if ($page !== 'customer' || $id < 1) {
                        throw new DomainException('Select a customer to edit.');
                    }
                    $name = field($_POST, 'name');
                    if ($name === '' || mb_strlen($name) > 100) {
                        throw new DomainException('Enter a customer name of 1 to 100 characters.');
                    }
                    $updated = query("UPDATE users SET name = ? WHERE id = ? AND role = 'customer'", [$name, $id]);
                    if (!$updated->rowCount() && !query(
                        "SELECT id FROM users WHERE id = ? AND role = 'customer'", [$id]
                    )->fetch()) {
                        redirect('customer', ['id' => $id]);
                    }
                    $_SESSION['flash'] = 'Customer name saved.';
                    redirect('customer', ['id' => $id]);

                case 'book':
                    requireUser($user);
                    $travelers = integer($_POST, 'travelers', 1, 20);
                    $departure = field($_POST, 'departure');
                    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $departure);
                    if (!$date || $date->format('Y-m-d') !== $departure || $date <= new DateTimeImmutable('today')
                        || $date > new DateTimeImmutable('+2 years today')) {
                        throw new DomainException('Choose a departure between tomorrow and two years from today.');
                    }
                    $token = field($_POST, 'request_token');
                    if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
                        throw new DomainException('Reload the package page before submitting.');
                    }
                    $saved = query(
                        'INSERT INTO bookings (user_id, package_id, departure, travelers, total, request_token)
                         SELECT ?, id, ?, ?, price * ?, ? FROM tour_packages WHERE id = ? AND active = 1
                         ON DUPLICATE KEY UPDATE request_token = bookings.request_token',
                        [$user['id'], $departure, $travelers, $travelers, hash('sha256', $user['id'] . ':' . $token), $id]
                    );
                    if (!$saved->rowCount() && !query('SELECT id FROM bookings WHERE request_token = ?',
                        [hash('sha256', $user['id'] . ':' . $token)])->fetch()) {
                        throw new DomainException('This package is currently unavailable.');
                    }
                    $_SESSION['flash'] = 'Booking request submitted. You can track its status here.';
                    redirect('trips');

                case 'packing':
                    requireUser($user);
                    $package = activePackage($id);
                    $conditions = field($_GET, 'conditions');
                    $items = packingItems($package, $conditions);
                    $checked = is_array($_POST['checked'] ?? null) ? $_POST['checked'] : [];
                    db()->beginTransaction();
                    try {
                        query('SELECT id FROM users WHERE id = ? FOR UPDATE', [$user['id']]);
                        $previous = json_decode((string) query(
                            'SELECT checked_items FROM packing_checklists WHERE user_id = ? AND package_id = ?',
                            [$user['id'], $id]
                        )->fetchColumn(), true) ?? [];
                        $selection = array_merge(array_diff($previous, array_keys($items)),
                            array_intersect(array_keys($items), array_filter($checked, 'is_string')));
                        $encoded = json_encode(array_values($selection), JSON_THROW_ON_ERROR);
                        query('INSERT INTO packing_checklists (user_id, package_id, checked_items) VALUES (?, ?, ?)
                            ON DUPLICATE KEY UPDATE checked_items = ?', [$user['id'], $id, $encoded, $encoded]);
                        db()->commit();
                    } catch (Throwable $exception) {
                        if (db()->inTransaction()) {
                            db()->rollBack();
                        }
                        throw $exception;
                    }
                    $_SESSION['flash'] = 'Packing checklist saved.';
                    redirect('packing', ['id' => $id, 'conditions' => $conditions]);

                case 'status':
                    requireUser($user, true);
                    $status = field($_POST, 'status');
                    if (!in_array($status, ['confirmed', 'declined'], true)) {
                        throw new DomainException('Choose a valid booking decision.');
                    }
                    $booking = integer($_POST, 'booking', 1, PHP_INT_MAX);
                    $updated = query("UPDATE bookings SET status = ? WHERE id = ? AND status = 'pending'
                        AND departure > ?", [$status, $booking, date('Y-m-d')]);
                    $_SESSION['flash'] = $updated->rowCount() ? 'Booking ' . $status . '.'
                        : 'This request has already been decided or its departure has passed.';
                    redirect('admin');

                case 'package':
                    requireUser($user, true);
                    $title = field($_POST, 'title');
                    $description = field($_POST, 'description');
                    $type = field($_POST, 'type');
                    $destination = integer($_POST, 'destination', 1, PHP_INT_MAX);
                    $price = integer($_POST, 'price', 1, 10000000);
                    $days = integer($_POST, 'days', 1, 90);
                    if (!$title || strlen($title) > 120 || !$description || strlen($description) > 5000
                        || !in_array($type, TRIP_TYPES, true)
                        || !query('SELECT id FROM destinations WHERE id = ?', [$destination])->fetch()) {
                        throw new DomainException('Enter a title, description, destination and trip type.');
                    }
                    $values = [$destination, $title, $description, $type, $price, $days, (int) isset($_POST['active'])];
                    try {
                        if ($id > 0) {
                            query('UPDATE tour_packages SET destination_id=?, title=?, description=?, trip_type=?,
                                price=?, days=?, active=? WHERE id=?', [...$values, $id]);
                        } else {
                            query('INSERT INTO tour_packages (destination_id,title,description,trip_type,price,days,active)
                                VALUES (?,?,?,?,?,?,?)', $values);
                        }
                    } catch (PDOException $exception) {
                        if ($exception->getCode() !== '23000') {
                            throw $exception;
                        }
                        throw new DomainException('A package already uses that title.');
                    }
                    $_SESSION['flash'] = 'Package saved.';
                    redirect('admin');

                default:
                    throw new DomainException('Unknown form action.');
            }
        } catch (DomainException $exception) {
            http_response_code(422);
            $error = $exception->getMessage();
        }
    }

    switch ($page) {
        case 'home':
        case 'surprise':
            $type = field($_GET, 'type');
            $budget = field($_GET, 'budget');
            $parameters = [];
            $sql = PACKAGE_SELECT . ' WHERE p.active = 1';
            if (in_array($type, TRIP_TYPES, true)) {
                $sql .= ' AND p.trip_type = ?';
                $parameters[] = $type;
            }
            if ($budget !== '') {
                try {
                    $parameters[] = integer($_GET, 'budget', 1, 10000000);
                    $sql .= ' AND p.price <= ?';
                } catch (DomainException $exception) {
                    $error = $exception->getMessage();
                }
            }
            $packages = [];
            if (!$error && $page === 'home') {
                $packages = query($sql . ' ORDER BY p.id', $parameters)->fetchAll();
            } elseif (!$error && isset($_GET['reveal'])) {
                $sql .= ' AND EXISTS (SELECT 1 FROM surprise_destinations s WHERE s.destination_id = p.destination_id)';
                $packages = query($sql . ' ORDER BY RAND() LIMIT 1', $parameters)->fetchAll();
            }
            break;

        case 'package':
        case 'packing':
            $package = query(PACKAGE_SELECT . ' WHERE p.id = ? AND p.active = 1', [$id])->fetch();
            if (!$package) {
                $page = 'missing';
                http_response_code(404);
                break;
            }
            $services = query('SELECT name FROM services WHERE package_id = ? ORDER BY name', [$id])->fetchAll();
            $conditions = field($_GET, 'conditions');
            $items = packingItems($package, $conditions);
            $checked = $user ? json_decode((string) query(
                'SELECT checked_items FROM packing_checklists WHERE user_id = ? AND package_id = ?',
                [$user['id'], $id]
            )->fetchColumn(), true) ?? [] : [];
            break;

        case 'trips':
        case 'admin':
            requireUser($user, $page === 'admin');
            $sql = 'SELECT b.*, p.title, u.name, u.email FROM bookings b
                JOIN tour_packages p ON p.id = b.package_id JOIN users u ON u.id = b.user_id';
            $bookings = $page === 'admin' ? query($sql . ' ORDER BY b.id DESC')->fetchAll()
                : query($sql . ' WHERE b.user_id = ? ORDER BY b.id DESC', [$user['id']])->fetchAll();
            if ($page === 'admin') {
                $packages = query(PACKAGE_SELECT . ' ORDER BY p.id')->fetchAll();
            }
            break;

        case 'customer':
            requireUser($user, true);
            $customer = query("SELECT id, name, email FROM users WHERE id = ? AND role = 'customer'", [$id])->fetch();
            if (!$customer) {
                $page = 'missing';
                http_response_code(404);
            }
            break;

        case 'customers':
            requireUser($user, true);
            $search = mb_substr(field($_GET, 'q'), 0, 254);
            $after = max(0, (int) field($_GET, 'after'));
            $pattern = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $customers = query(
                "SELECT id, name, email FROM users WHERE role = 'customer' AND id > ?
                 AND (name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!')
                 ORDER BY id LIMIT 51",
                [$after, $pattern, $pattern]
            )->fetchAll();
            $nextCustomer = count($customers) > 50 ? (int) $customers[49]['id'] : null;
            $customers = array_slice($customers, 0, 50);
            break;

        case 'edit':
            requireUser($user, true);
            $destinations = query('SELECT id, name FROM destinations ORDER BY name')->fetchAll();
            $package = $id > 0 ? query('SELECT * FROM tour_packages WHERE id = ?', [$id])->fetch() : [];
            if ($package === false) {
                $page = 'missing';
                http_response_code(404);
            }
            if ($error && $page === 'edit') {
                $package = [
                    'title' => field($_POST, 'title'), 'destination_id' => field($_POST, 'destination'),
                    'trip_type' => field($_POST, 'type'), 'description' => field($_POST, 'description'),
                    'price' => field($_POST, 'price'), 'days' => field($_POST, 'days'), 'active' => isset($_POST['active']),
                ];
            }
            break;

        case 'login':
        case 'register':
            break;

        default:
            http_response_code(404);
            $page = 'missing';
    }
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(503);
    $page = 'database';
    $user = null;
    $error = '';
}

if (defined('TRAVELTRIP_JSON')) {
    $data = match ($page) {
        'home', 'surprise' => ['packages' => $packages],
        'package' => [
            'package' => $package,
            'services' => array_column($services, 'name'),
            'requestToken' => bin2hex(random_bytes(32)),
            'minDeparture' => date('Y-m-d', strtotime('tomorrow')),
            'maxDeparture' => date('Y-m-d', strtotime('+2 years')),
        ],
        'packing' => ['package' => $package, 'items' => $items, 'checked' => $checked],
        'trips' => ['bookings' => array_map(static fn(array $booking): array =>
            array_intersect_key($booking, array_flip(['id', 'title', 'departure', 'travelers', 'total', 'status'])), $bookings)],
        'admin' => [
            'packages' => $packages,
            'bookings' => array_map(static function (array $booking): array {
                $result = array_intersect_key($booking, array_flip([
                    'id', 'title', 'departure', 'travelers', 'total', 'status', 'name', 'email',
                ]));
                $result['canDecide'] = $booking['status'] === 'pending' && $booking['departure'] > date('Y-m-d');
                return $result;
            }, $bookings),
        ],
        'customer' => ['customer' => $customer],
        'customers' => ['customers' => $customers, 'search' => $search, 'after' => $after, 'nextCustomer' => $nextCustomer],
        'edit' => ['package' => $package, 'destinations' => $destinations],
        default => [],
    };
    jsonResponse($data + [
        'page' => $page, 'user' => $user, 'csrf' => $_SESSION['csrf'],
        'tripTypes' => TRIP_TYPES, 'error' => $error, 'flash' => $flash,
    ]);
}

require __DIR__ . '/view.php';
