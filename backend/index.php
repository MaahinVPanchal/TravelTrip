<?php

declare(strict_types=1);

require __DIR__ . '/app.php';
require __DIR__ . '/operations.php';
require __DIR__ . '/memberships.php';
require __DIR__ . '/braintree-checkout.php';
require __DIR__ . '/surprise-rewards.php';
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
    $user = null;
    if (isset($_SESSION['user_id'])) {
        $user = query(
            'SELECT u.id, u.name, u.email, u.role, COALESCE(c.session_version, 0) AS session_version
             FROM users u LEFT JOIN customer_profiles c ON c.user_id = u.id
             WHERE u.id = ? AND COALESCE(c.active, 1) = 1',
            [$_SESSION['user_id']]
        )->fetch();
        if (!$user || (int) $user['session_version'] !== ($_SESSION['session_version'] ?? 0)) {
            $_SESSION = ['flash' => 'Please sign in again.'];
            session_regenerate_id(true);
            redirect('login');
        }
        unset($user['session_version']);
        $user['proExpiry'] = $user['role'] === 'customer' ? proExpiry((int) $user['id']) : null;
        $user['surpriseCount'] = $user['proExpiry'] ? pendingSurpriseCount((int) $user['id']) : 0;
    }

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
                        $account = query(
                            'SELECT u.id, u.role, u.password_hash, COALESCE(c.session_version, 0) AS session_version
                             FROM users u LEFT JOIN customer_profiles c ON c.user_id = u.id
                             WHERE u.email = ? AND COALESCE(c.active, 1) = 1',
                            [$email]
                        )->fetch();
                        if (!$account || strlen($password) > 72 || str_contains($password, "\0")
                            || !password_verify($password, $account['password_hash'])) {
                            throw new DomainException('Check your email and password and try again.');
                        }
                    }
                    session_regenerate_id(true);
                    $_SESSION = ['user_id' => $account['id'], 'last_activity' => $now,
                        'session_version' => (int) ($account['session_version'] ?? 0)];
                    $returnPage = field($_GET, 'return') === 'packing' ? 'packing' : 'package';
                    if ($account['role'] === 'agent') {
                        redirect('assistance');
                    }
                    redirect($account['role'] === 'admin' ? 'admin' : ($id > 0 ? $returnPage : 'home'),
                        $id > 0 ? ['id' => $id] : []);

                case 'logout':
                    $_SESSION = [];
                    session_regenerate_id(true);
                    redirect();

                case 'surprise-spin':
                case 'surprise-reserve':
                    requireUser($user);
                    if ($user['role'] !== 'customer') {
                        throw new DomainException('Surprise rewards are for customers.');
                    }
                    $source = integer($_POST, 'source', 1, PHP_INT_MAX);
                    $reserve = field($_POST, 'action') === 'surprise-reserve';
                    $rewardId = claimSurprise((int) $user['id'], $source, $reserve, $_POST);
                    if ($reserve) {
                        $_SESSION['flash'] = 'Your complimentary trip request is awaiting confirmation.';
                        redirect('booking', ['id' => $rewardId]);
                    }
                    redirect('surprise', ['reward' => $rewardId]);

                case 'braintree-payment':
                    requireUser($user);
                    if ($page !== 'checkout' || $id < 0 || $user['role'] !== 'customer') {
                        throw new DomainException('Open checkout from your customer account to pay.');
                    }
                    completeCheckout((int) $user['id'], braintreeConfig(), $_POST, $id);
                    if ($id) {
                        redirect('booking', ['id' => $id]);
                    }
                    redirect('membership');

                case 'agent-create':
                    requireUser($user, true);
                    createAgent($_POST);
                    $_SESSION['flash'] = 'Travel agent account created.';
                    redirect('assistance');

                case 'assistance-request':
                    requireUser($user);
                    requestAssistance($user, $_POST);
                    $_SESSION['flash'] = 'Assistance request submitted.';
                    redirect('assistance');

                case 'assistance-assign':
                    requireUser($user, true);
                    $request = integer($_POST, 'request', 1, PHP_INT_MAX);
                    $agent = integer($_POST, 'agent', 1, PHP_INT_MAX);
                    $updated = query(
                        "UPDATE agent_requests r JOIN users a ON a.id = ? AND a.role = 'agent'
                         SET r.agent_id = a.id WHERE r.id = ? AND r.status = 'open' AND NOT (r.agent_id <=> a.id)",
                        [$agent, $request]
                    );
                    if (!$updated->rowCount()) {
                        throw new DomainException('Choose a different agent for an open request.');
                    }
                    $_SESSION['flash'] = 'Travel agent assigned.';
                    redirect('assistance');

                case 'assistance-resolve':
                    requireUser($user);
                    $request = integer($_POST, 'request', 1, PHP_INT_MAX);
                    $response = field($_POST, 'response');
                    if ($user['role'] !== 'agent' || $response === '' || mb_strlen($response) > 2000) {
                        throw new DomainException('Enter a response of up to 2,000 characters for your assigned request.');
                    }
                    $updated = query(
                        "UPDATE agent_requests SET response = ?, status = 'resolved'
                         WHERE id = ? AND agent_id = ? AND status = 'open'", [$response, $request, $user['id']]
                    );
                    if (!$updated->rowCount()) {
                        throw new DomainException('This request is no longer assigned to you or has already been resolved.');
                    }
                    $_SESSION['flash'] = 'Response sent to the customer.';
                    redirect('assistance');

                case 'assistance-book':
                    requireUser($user);
                    if ($user['role'] !== 'agent') {
                        throw new DomainException('Only the assigned agent can create this booking.');
                    }
                    $request = integer($_POST, 'request', 1, PHP_INT_MAX);
                    $packageId = integer($_POST, 'package', 1, PHP_INT_MAX);
                    [$departure, $travelers] = readBookingDetails($_POST);
                    $booking = transaction(static function () use ($user, $request, $packageId, $departure, $travelers): int {
                        $assigned = query(
                            "SELECT r.user_id, r.booking_id FROM agent_requests r
                             LEFT JOIN customer_profiles c ON c.user_id = r.user_id
                             WHERE r.id = ? AND r.agent_id = ? AND r.status = 'open' AND r.topic = 'booking'
                             AND COALESCE(c.active, 1) = 1 FOR UPDATE", [$request, $user['id']]
                        )->fetch();
                        if (!$assigned) {
                            throw new DomainException('This booking request is unavailable.');
                        }
                        if ($assigned['booking_id']) {
                            return (int) $assigned['booking_id'];
                        }
                        $booking = submitBooking((int) $assigned['user_id'], (int) $user['id'], $packageId,
                            $departure, $travelers, hash('sha256', 'agent-request:' . $request));
                        query('UPDATE agent_requests SET booking_id = ? WHERE id = ?', [$booking, $request]);
                        return $booking;
                    });
                    $_SESSION['flash'] = 'Booking request saved for the customer.';
                    redirect('booking', ['id' => $booking]);

                case 'customer-save':
                    requireUser($user, true);
                    if ($page !== 'customer' || $id < 0) {
                        throw new DomainException('Open the customer form to save a record.');
                    }
                    $customerId = saveCustomer($id, $_POST);
                    $_SESSION['flash'] = $id ? 'Customer saved.' : 'Customer account created.';
                    redirect('customer', ['id' => $customerId]);

                case 'customer-retire':
                case 'customer-restore':
                    requireUser($user, true);
                    if ($page !== 'customer' || $id < 1) {
                        throw new DomainException('Open a customer account to change its status.');
                    }
                    $active = field($_POST, 'action') === 'customer-restore';
                    setCustomerActive($id, $active);
                    $_SESSION['flash'] = $active ? 'Customer account restored.' : 'Customer account retired.';
                    redirect('customer', ['id' => $id]);

                case 'book':
                    requireUser($user);
                    if ($user['role'] === 'agent') {
                        throw new DomainException('Travel agents work from assigned assistance requests.');
                    }
                    [$departure, $travelers] = readBookingDetails($_POST);
                    $token = field($_POST, 'request_token');
                    if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
                        throw new DomainException('Reload the package page before submitting.');
                    }
                    transaction(static fn(): int => submitBooking((int) $user['id'], (int) $user['id'],
                        $id, $departure, $travelers, hash('sha256', $user['id'] . ':' . $token)));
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
                    changeBooking($booking, $user, $status, $_POST);
                    $_SESSION['flash'] = 'Booking ' . $status . '.';
                    redirect($page === 'booking' ? 'booking' : 'admin', $page === 'booking' ? ['id' => $booking] : []);

                case 'booking-update':
                case 'booking-cancel':
                    requireUser($user);
                    if ($page !== 'booking' || $id < 1) {
                        throw new DomainException('Open a booking to make changes.');
                    }
                    $action = field($_POST, 'action') === 'booking-update' ? 'updated' : 'cancelled';
                    changeBooking($id, $user, $action, $_POST);
                    $_SESSION['flash'] = 'Booking ' . $action . '.';
                    redirect('booking', ['id' => $id]);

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

    if ($page === 'surprise' && (!$user || (!$user['proExpiry'] && $user['role'] !== 'admin'))) {
        redirect('membership');
    }

    switch ($page) {
        case 'membership':
            $plans = query("SELECT * FROM membership_plans ORDER BY fee")->fetchAll();
            foreach ($plans as &$plan) {
                if ($plan['code'] === 'pro') {
                    try {
                        $plan += braintreeOffer(braintreeConfig(), $plan);
                    } catch (DomainException $exception) {
                        $error = $exception->getMessage();
                    }
                }
            }
            unset($plan);
            $payments = ($user['role'] ?? '') === 'customer' ? query(
                'SELECT reference, transaction_id, amount, currency, status, created_at, expires_at FROM braintree_payments
                 WHERE user_id = ? ORDER BY created_at DESC, reference LIMIT 20', [$user['id']]
            )->fetchAll() : [];
            break;

        case 'checkout':
            if (defined('TRAVELTRIP_JSON')) {
                jsonResponse(['error' => 'Open the Braintree checkout page in your browser.'], 404);
            }
            requireUser($user);
            $checkout = null;
            $checkoutBooking = null;
            if ($user['role'] !== 'customer') {
                redirect('membership');
            }
            header('Cache-Control: no-store');
            if (!$error) {
                try {
                    $checkoutBooking = $id > 0 ? payableTour($id, (int) $user['id']) : null;
                    $plan = $checkoutBooking ? [] : query("SELECT * FROM membership_plans WHERE code = 'pro'")->fetch();
                    $checkout = checkoutSession((int) $user['id'], braintreeConfig(), $plan, $checkoutBooking);
                } catch (DomainException $exception) {
                    $error = $exception->getMessage();
                }
            }
            break;

        case 'assistance':
            requireUser($user);
            $requests = assistanceRequests($user);
            $agents = $user['role'] === 'admin' ? query(
                "SELECT id, name, email FROM users WHERE role = 'agent' ORDER BY name, id"
            )->fetchAll() : [];
            $assistanceBookings = $user['proExpiry'] ? query(
                BOOKING_SELECT . ' WHERE b.user_id = ? ORDER BY b.id DESC', [$user['id']]
            )->fetchAll() : [];
            $assistanceBookings = array_map(static fn(array $row): array => array_intersect_key(
                $row, array_flip(['id', 'title', 'departure'])
            ), $assistanceBookings);
            $assistanceTopic = field($_GET, 'topic');
            $agentPackages = $user['role'] === 'agent'
                ? query('SELECT id, title FROM tour_packages WHERE active = 1 ORDER BY title')->fetchAll() : [];
            $minDeparture = date('Y-m-d', strtotime('tomorrow'));
            $maxDeparture = date('Y-m-d', strtotime('+2 years'));
            break;
        case 'home':
        case 'surprise':
            $rewards = !empty($user['proExpiry']) && $page === 'surprise' ? surpriseRewards((int) $user['id']) : [];
            $selectedReward = (int) field($_GET, 'reward');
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
            $admin = $page === 'admin';
            requireUser($user, $admin);
            if ($user['role'] === 'agent') {
                redirect('assistance');
            }
            $bookingStatus = field($_GET, 'status');
            $bookingStatus = in_array($bookingStatus, BOOKING_STATUSES, true) ? $bookingStatus : '';
            $conditions = $admin ? [] : ['b.user_id = ?'];
            $parameters = $admin ? [] : [$user['id']];
            if ($bookingStatus !== '') {
                $conditions[] = 'b.status = ?';
                $parameters[] = $bookingStatus;
            }
            $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
            $bookings = array_map(static function (array $booking) use ($admin): array {
                unset($booking['user_id']);
                if (!$admin) {
                    unset($booking['name'], $booking['email']);
                }
                return $booking + bookingOptions($booking, $admin);
            }, query(BOOKING_SELECT . $where . ' ORDER BY b.id DESC', $parameters)->fetchAll());
            if ($admin) {
                $packages = query(PACKAGE_SELECT . ' ORDER BY p.id')->fetchAll();
            }
            break;

        case 'booking':
            requireUser($user);
            $admin = $user['role'] === 'admin';
            $agent = $user['role'] === 'agent';
            $booking = query(BOOKING_SELECT . ' WHERE b.id = ?', [$id])->fetch();
            if (!$booking || (!$admin && ($agent ? !assignedBooking($id, (int) $user['id'])
                : (int) $booking['user_id'] !== (int) $user['id']))) {
                $page = 'missing';
                http_response_code(404);
                break;
            }
            unset($booking['user_id']);
            if (!$admin) {
                unset($booking['name'], $booking['email']);
            }
            $booking += bookingOptions($booking, $admin);
            $tourPayment = tourPaymentRecord($id);
            $history = query(
                'SELECT e.id, e.action, e.status, e.departure, e.travelers, e.total, e.created_at, u.role AS actor_role
                 FROM booking_events e LEFT JOIN users u ON u.id = e.actor_id
                 WHERE e.booking_id = ? ORDER BY e.id DESC', [$id]
            )->fetchAll();
            break;

        case 'reports':
            requireUser($user, true);
            $from = field($_GET, 'from');
            $to = field($_GET, 'to');
            $report = null;
            try {
                $report = transaction(static fn(): array => bookingReport($from, $to));
            } catch (DomainException $exception) {
                $error = $exception->getMessage();
                http_response_code(422);
            }
            break;

        case 'customer':
            requireUser($user, true);
            $customer = $id > 0 ? query(
                "SELECT u.id, u.name, u.email, COALESCE(c.phone, '') AS phone,
                 COALESCE(c.address, '') AS address, COALESCE(c.active, 1) AS active
                 FROM users u LEFT JOIN customer_profiles c ON c.user_id = u.id
                 WHERE u.id = ? AND u.role = 'customer'", [$id]
            )->fetch() : ['id' => 0, 'name' => '', 'email' => '', 'phone' => '', 'address' => '', 'active' => 1];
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
                "SELECT u.id, u.name, u.email, COALESCE(c.active, 1) AS active
                 FROM users u LEFT JOIN customer_profiles c ON c.user_id = u.id WHERE u.role = 'customer' AND u.id > ?
                 AND (u.name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!')
                 ORDER BY u.id LIMIT 51",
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
        'membership' => compact('plans', 'payments'),
        'assistance' => compact('requests', 'agents', 'assistanceBookings', 'assistanceTopic', 'agentPackages', 'minDeparture', 'maxDeparture')
            + ['assistanceTopics' => ASSISTANCE_TOPICS, 'selectedBooking' => $id],
        'home' => ['packages' => $packages],
        'surprise' => compact('packages', 'rewards', 'selectedReward') + [
            'minDeparture' => date('Y-m-d', strtotime('tomorrow')),
            'maxDeparture' => date('Y-m-d', strtotime('+2 years')),
        ],
        'package' => [
            'package' => $package,
            'services' => array_column($services, 'name'),
            'requestToken' => bin2hex(random_bytes(32)),
            'minDeparture' => date('Y-m-d', strtotime('tomorrow')),
            'maxDeparture' => date('Y-m-d', strtotime('+2 years')),
        ],
        'packing' => ['package' => $package, 'items' => $items, 'checked' => $checked],
        'trips', 'admin' => ['bookings' => $bookings, 'bookingStatus' => $bookingStatus, 'bookingStatuses' => BOOKING_STATUSES]
            + ($page === 'admin' ? ['packages' => $packages] : []),
        'booking' => ['booking' => $booking, 'history' => $history, 'tourPayment' => $tourPayment, 'minDeparture' => date('Y-m-d', strtotime('tomorrow')),
            'maxDeparture' => date('Y-m-d', strtotime('+2 years'))],
        'reports' => ['report' => $report, 'from' => $from, 'to' => $to],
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
