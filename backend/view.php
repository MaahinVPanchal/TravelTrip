<?php

function formFields(string $action): void
{
    ?>
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <input type="hidden" name="action" value="<?= e($action) ?>">
    <?php
}

function typeOptions(string $selected): void
{
    foreach (TRIP_TYPES as $type) {
        ?>
        <option <?= $selected === $type ? 'selected' : '' ?>><?= e($type) ?></option>
        <?php
    }
}

function packageCard(array $package): void
{
    ?>
    <article class="trip-card h-100">
        <?php if ($package['image_url'] !== ''): ?>
            <img src="<?= e($package['image_url']) ?>" alt="" loading="lazy" width="600" height="400">
        <?php endif; ?>
        <div class="p-4">
            <p class="meta mb-2"><?= e($package['destination']) ?> · <?= e($package['days']) ?> days · <?= e($package['trip_type']) ?></p>
            <h3 class="h4"><?= e($package['title']) ?></h3>
            <p class="text-secondary"><?= e($package['description']) ?></p>
            <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                <div><strong><?= money($package['price']) ?></strong> <small class="text-secondary">/ person</small></div>
                <a class="btn btn-outline-dark" href="<?= e(url('package', ['id' => $package['id']])) ?>">View trip</a>
            </div>
        </div>
    </article>
    <?php
}

$titles = [
    'home' => 'Explore trips', 'surprise' => 'Surprise Destination',
    'package' => $package['title'] ?? 'Package', 'packing' => 'Packing checklist',
    'login' => 'Sign in', 'register' => 'Create an account', 'trips' => 'My bookings',
    'admin' => 'Admin dashboard', 'customers' => 'Customers', 'customer' => $id ? 'Edit customer' : 'Add customer',
    'booking' => 'Booking details', 'reports' => 'Reports',
    'membership' => 'Membership plans', 'assistance' => 'Travel-agent assistance',
    'checkout' => $id ? 'Tour checkout' : 'Pro checkout',
    'edit' => $id ? 'Edit package' : 'Add package',
    'missing' => 'Page unavailable', 'database' => 'Database setup',
];
$navigation = ['home' => 'Explore', 'surprise' => 'Surprise Destination', 'membership' => 'Membership'];
$role = $user['role'] ?? '';
if ($role === 'customer') {
    $navigation += ['trips' => 'My bookings', 'assistance' => 'Agent assistance'];
} elseif ($role === 'admin') {
    $navigation += ['admin' => 'Admin', 'assistance' => 'Travel agents'];
} elseif ($role === 'agent') {
    $navigation['assistance'] = 'Assigned requests';
}
$activeNavigation = match ($page) {
    'package', 'packing' => 'home',
    'checkout' => $id ? 'trips' : 'membership',
    'booking' => ['admin' => 'admin', 'agent' => 'assistance'][$role] ?? 'trips',
    'customers', 'customer', 'edit', 'reports' => 'admin',
    default => $page,
};
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titles[$page]) ?> | Roamwell</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css"
          integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/style.css">
    <script src="assets/weather.js" defer></script>
</head>
<body>
<header class="site-header">
    <nav class="container site-nav" aria-label="Main navigation">
        <a class="brand" href="<?= e(url()) ?>">Roamwell<span>.</span></a>
        <ul class="site-nav-links">
            <?php foreach ($navigation as $target => $label): ?>
                <li><a href="<?= e(url($target)) ?>" <?= $activeNavigation === $target ? 'aria-current="page"' : '' ?>><?= e($label) ?><?php if ($target === 'surprise' && !empty($user['surpriseCount'])): ?>
                    <span class="surprise-count" aria-label="<?= e($user['surpriseCount']) ?> unclaimed rewards"><?= e($user['surpriseCount']) ?></span>
                <?php endif; ?></a></li>
            <?php endforeach; ?>
        </ul>
        <?php if ($user): ?>
            <?php $accountLabel = ['admin' => 'Administrator', 'agent' => 'Travel agent'][$role] ?? ($user['proExpiry'] ? 'Pro member' : 'Standard member'); ?>
            <details class="site-account">
                <summary><span class="site-account-name"><?= e($user['name']) ?></span><span class="site-account-tier"><?= e($accountLabel) ?></span></summary>
                <div class="site-account-panel">
                    <p class="mb-2 text-break"><?= e($user['email']) ?></p>
                    <form method="post" action="<?= e(url()) ?>">
                        <?php formFields('logout'); ?>
                        <button class="btn btn-sm btn-outline-dark">Sign out</button>
                    </form>
                </div>
            </details>
        <?php else: ?>
            <a class="btn btn-sm btn-primary site-sign-in" href="<?= e(url('login')) ?>">Sign in</a>
        <?php endif; ?>
    </nav>
</header>
<main>
    <?php if ($error || $flash): ?>
        <div class="container pt-3">
            <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
            <?php if ($flash): ?><div class="alert alert-success" role="status"><?= e($flash) ?></div><?php endif; ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($user['surpriseCount']) && $page !== 'surprise'): ?>
        <div class="container pt-3">
            <aside class="surprise-notice">
                <strong><?= $user['surpriseCount'] === 1 ? 'A complimentary trip is waiting' : 'You have complimentary trips to claim' ?></strong>
                <a href="<?= e(url('surprise')) ?>">Open Surprise Destination</a>
            </aside>
        </div>
    <?php endif; ?>

    <?php if ($page === 'home'): ?>
        <section class="container pt-4">
            <div class="hero">
                <div class="hero-copy">
                    <h1>Find your next<br> getaway.</h1>
                    <p>Explore trips across India, check the weather, and build a packing list for the road.</p>
                    <a class="btn btn-sun" href="#packages">Browse trips</a>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($page === 'checkout'): ?>
        <?php require __DIR__ . '/checkout-view.php'; ?>
    <?php elseif (in_array($page, ['membership', 'assistance'], true)): ?>
        <?php require __DIR__ . '/membership-view.php'; ?>
    <?php elseif (in_array($page, ['home', 'surprise'], true)): ?>
        <section class="container section-space" id="packages">
            <?php if ($page === 'surprise'): ?>
                <h1>Surprise Destination</h1>
                <?php require __DIR__ . '/surprise-view.php'; ?>
                <h2 class="h3 mt-5">Explore a surprise getaway</h2>
                <p class="text-secondary">Choose a trip style or budget to find a package at its listed price.</p>
            <?php else: ?>
                <h2>Explore trips</h2>
            <?php endif; ?>
            <form method="get" action="index.php#packages" class="surface row g-3 align-items-end mx-0 mb-4 p-3">
                <input type="hidden" name="page" value="<?= e($page) ?>">
                <div class="col-sm">
                    <label for="type" class="form-label">Trip type</label>
                    <select id="type" name="type" class="form-select">
                        <option value="">Any trip type</option>
                        <?php typeOptions($type); ?>
                    </select>
                </div>
                <div class="col-sm">
                    <label for="budget" class="form-label">Max budget per person (₹)</label>
                    <input id="budget" name="budget" class="form-control" type="number" min="1" max="10000000"
                           value="<?= e($budget) ?>" placeholder="Any budget">
                </div>
                <div class="col-sm-auto">
                    <?php if ($page === 'surprise'): ?>
                        <button class="btn btn-primary" name="reveal" value="1">Reveal a trip</button>
                    <?php else: ?>
                        <button class="btn btn-primary">Filter trips</button>
                        <a href="<?= e(url()) ?>#packages" class="btn btn-link">Clear</a>
                    <?php endif; ?>
                </div>
            </form>
            <?php if ($packages): ?>
                <div class="row g-4">
                    <?php foreach ($packages as $trip): ?>
                        <div class="col-md-6 col-lg-4"><?php packageCard($trip); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php elseif (!$error && ($page === 'home' || isset($_GET['reveal']))): ?>
                <p class="surface p-4">No trips match these filters. Try a different style or a higher budget.</p>
            <?php endif; ?>
        </section>
    <?php elseif ($page === 'package'): ?>
        <section class="container section-space">
            <div class="row g-4">
                <div class="col-lg-8">
                    <?php if ($package['image_url'] !== ''): ?>
                        <img class="detail-image mb-4" src="<?= e($package['image_url']) ?>" alt="">
                    <?php endif; ?>
                    <p class="meta mb-2"><?= e($package['destination']) ?>, <?= e($package['region']) ?> · <?= e($package['days']) ?> days · <?= e($package['trip_type']) ?></p>
                    <h1><?= e($package['title']) ?></h1>
                    <p class="lead"><?= nl2br(e($package['description'])) ?></p>
                    <?php if ($services): ?>
                        <h2 class="h4 mt-4">What’s included</h2>
                        <ul><?php foreach ($services as $service): ?><li><?= e($service['name']) ?></li><?php endforeach; ?></ul>
                    <?php endif; ?>
                    <?php if (!empty($user['proExpiry'])): ?><p><a href="<?= e(url('assistance', ['topic' => 'services'])) ?>">Ask an agent about trip services</a></p><?php endif; ?>
                    <section class="surface p-4 mt-4" data-weather data-lat="<?= e($package['latitude']) ?>" data-lon="<?= e($package['longitude']) ?>">
                        <h2 class="h4">Weather in <?= e($package['destination']) ?></h2>
                        <p data-weather-status role="status">Loading local weather…</p>
                        <noscript><p>Enable JavaScript to see the forecast.</p></noscript>
                        <div data-forecast class="forecast"></div>
                        <small><a href="https://open-meteo.com/">Weather data by Open-Meteo</a></small>
                    </section>
                </div>
                <div class="col-lg-4">
                    <aside class="surface p-4">
                        <h2 class="h4">Request this trip</h2>
                        <p><strong class="fs-3"><?= money($package['price']) ?></strong> per person</p>
                        <?php if (($user['role'] ?? '') === 'agent'): ?>
                            <a href="<?= e(url('assistance')) ?>">Open assigned requests</a>
                        <?php elseif ($user): ?>
                            <form method="post">
                                <?php formFields('book'); ?>
                                <input type="hidden" name="request_token" value="<?= e(bin2hex(random_bytes(32))) ?>">
                                <label for="departure" class="form-label">Departure date</label>
                                <input id="departure" name="departure" type="date" class="form-control mb-3" required
                                       min="<?= date('Y-m-d', strtotime('tomorrow')) ?>" max="<?= date('Y-m-d', strtotime('+2 years')) ?>"
                                       value="<?= e(field($_POST, 'departure')) ?>">
                                <label for="travelers" class="form-label">Travelers</label>
                                <input id="travelers" name="travelers" type="number" class="form-control mb-3" min="1" max="20" required
                                       value="<?= e(field($_POST, 'travelers') ?: '1') ?>">
                                <button class="btn btn-primary w-100">Submit booking request</button>
                            </form>
                            <p class="small text-secondary mt-3 mb-0">An administrator will review your request. You can track it under My bookings.</p>
                        <?php else: ?>
                            <a class="btn btn-primary w-100" href="<?= e(url('login', ['id' => $id])) ?>">Sign in to book</a>
                        <?php endif; ?>
                    </aside>
                    <a class="btn btn-outline-dark w-100 mt-3" href="<?= e(url('packing', ['id' => $id])) ?>">Build a packing checklist</a>
                </div>
            </div>
        </section>
    <?php elseif ($page === 'packing'): ?>
        <section class="container section-space narrow">
            <a href="<?= e(url('package', ['id' => $id])) ?>">← Back to trip</a>
            <h1 class="mt-3">Packing checklist</h1>
            <p><?= e($package['title']) ?> · <?= e($package['days']) ?> days · <?= e($package['trip_type']) ?></p>
            <form method="get" class="surface p-4 mb-3">
                <input type="hidden" name="page" value="packing">
                <input type="hidden" name="id" value="<?= e($id) ?>">
                <label for="conditions" class="form-label">Expected weather</label>
                <div class="d-flex gap-2 flex-wrap">
                    <select name="conditions" id="conditions" class="form-select w-auto">
                        <?php foreach (['' => 'Mild or unsure', 'cold' => 'Cold', 'rain' => 'Rainy', 'hot' => 'Hot'] as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $conditions === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-outline-dark">Update suggestions</button>
                </div>
            </form>
            <form method="post" class="surface p-4">
                <?php formFields('packing'); ?>
                <?php foreach ($items as $key => $label): ?>
                    <div class="form-check mb-2">
                        <input class="form-check-input" id="item-<?= e($key) ?>" name="checked[]" type="checkbox"
                               value="<?= e($key) ?>" <?= in_array($key, $checked, true) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="item-<?= e($key) ?>"><?= e($label) ?></label>
                    </div>
                <?php endforeach; ?>
                <?php if ($user): ?>
                    <button class="btn btn-primary mt-3">Save checklist</button>
                <?php else: ?>
                    <a class="btn btn-primary mt-3" href="<?= e(url('login', ['id' => $id, 'return' => 'packing'])) ?>">Sign in to save a checklist</a>
                <?php endif; ?>
            </form>
        </section>
    <?php elseif ($page === 'login' || $page === 'register'): ?>
        <section class="container section-space narrow">
            <div class="surface p-4 p-sm-5">
                <h1 class="mb-4"><?= e($titles[$page]) ?></h1>
                <form method="post">
                    <?php formFields($page); ?>
                    <?php if ($page === 'register'): ?>
                        <label for="name" class="form-label">Name</label>
                        <input class="form-control mb-3" id="name" name="name" autocomplete="name" maxlength="100" required value="<?= e(field($_POST, 'name')) ?>">
                    <?php endif; ?>
                    <label for="email" class="form-label">Email</label>
                    <input class="form-control mb-3" id="email" name="email" type="email" autocomplete="email" maxlength="254" required value="<?= e(field($_POST, 'email')) ?>">
                    <label for="password" class="form-label">Password</label>
                    <input class="form-control mb-3" id="password" name="password" type="password"
                           autocomplete="<?= $page === 'register' ? 'new-password' : 'current-password' ?>"
                           <?= $page === 'register' ? 'minlength="10"' : '' ?> maxlength="72" required>
                    <button class="btn btn-primary"><?= e($titles[$page]) ?></button>
                    <a class="btn btn-link" href="<?= e(url($page === 'login' ? 'register' : 'login',
                        $id ? ['id' => $id, 'return' => field($_GET, 'return')] : [])) ?>">
                        <?= $page === 'login' ? 'Create an account' : 'Sign in' ?>
                    </a>
                </form>
            </div>
        </section>
    <?php elseif ($page === 'admin' || $page === 'trips'): ?>
        <section class="container section-space">
            <h1><?= e($titles[$page]) ?></h1>
            <?php if ($page === 'admin'): ?>
                <div class="d-flex gap-2 mt-3">
                    <a class="btn btn-outline-dark" href="<?= e(url('customers')) ?>">Customers</a>
                    <a class="btn btn-outline-dark" href="<?= e(url('reports')) ?>">Reports</a>
                </div>
                <h2 class="h4 mt-4">Booking requests</h2>
            <?php endif; ?>
            <form method="get" class="d-flex gap-2 flex-wrap align-items-center mt-3">
                <input type="hidden" name="page" value="<?= e($page) ?>">
                <label for="booking-status">Status</label>
                <select class="form-select w-auto" id="booking-status" name="status">
                    <option value="">All statuses</option>
                    <?php foreach (BOOKING_STATUSES as $status): ?>
                        <option value="<?= e($status) ?>" <?= $bookingStatus === $status ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-outline-dark">Filter</button>
            </form>
            <?php if ($bookings): ?>
                <div class="surface table-responsive mt-3">
                    <table class="table align-middle mb-0">
                        <thead><tr><th scope="col">Trip</th><?php if ($page === 'admin'): ?><th scope="col">Customer</th><?php endif; ?>
                        <th scope="col">Departure</th><th scope="col">Travelers</th><th scope="col">Total</th><th scope="col">Status</th>
                        <?php if ($page === 'admin'): ?><th scope="col">Decision</th><?php endif; ?></tr></thead>
                        <tbody>
                        <?php foreach ($bookings as $booking): ?>
                            <tr>
                                <td><a href="<?= e(url('booking', ['id' => $booking['id']])) ?>"><?= e($booking['title']) ?></a>
                                    <small class="text-secondary">#<?= e($booking['id']) ?></small></td>
                                <?php if ($page === 'admin'): ?><td><?= e($booking['name']) ?><br><small><?= e($booking['email']) ?></small></td><?php endif; ?>
                                <td><?= e($booking['departure']) ?></td><td><?= e($booking['travelers']) ?></td>
                                <td><?= money($booking['total']) ?></td>
                                <td><span class="booking-status status-<?= e($booking['status']) ?>"><?= e(ucfirst($booking['status'])) ?></span>
                                    <?php if ($booking['canPay']): ?>
                                        <?php if ($admin): ?><small class="d-block mt-1">Awaiting payment</small>
                                        <?php else: ?><a class="d-block mt-1" href="<?= e(url('checkout', ['id' => $booking['id']])) ?>">Pay for trip</a><?php endif; ?>
                                    <?php elseif ($booking['payment_status'] === 'succeeded'): ?><small class="d-block mt-1">Paid</small><?php endif; ?>
                                </td>
                                <?php if ($page === 'admin'): ?>
                                    <td>
                                        <?php if ($booking['canDecide']): ?>
                                            <form method="post" class="d-flex gap-2">
                                                <?php formFields('status'); ?>
                                                <input type="hidden" name="booking" value="<?= e($booking['id']) ?>">
                                                <button class="btn btn-sm btn-primary" name="status" value="confirmed">Confirm</button>
                                                <button class="btn btn-sm btn-outline-danger" name="status" value="declined">Decline</button>
                                            </form>
                                        <?php elseif ($booking['status'] === 'pending'): ?>
                                            Departure passed
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="surface p-4 mt-3"><?= $bookingStatus ? 'No bookings match this status.' : 'There are no booking requests yet.' ?></p>
            <?php endif; ?>
            <?php if ($page === 'admin'): ?>
                <div class="d-flex justify-content-between align-items-center gap-3 mt-5 mb-3">
                    <h2 class="h4 m-0">Tour packages</h2><a class="btn btn-primary" href="<?= e(url('edit')) ?>">Add package</a>
                </div>
                <ul class="list-group">
                    <?php foreach ($packages as $trip): ?>
                        <li class="list-group-item d-flex align-items-center justify-content-between gap-3">
                            <div><strong><?= e($trip['title']) ?></strong><br>
                                <small><?= e($trip['destination']) ?> · <?= $trip['active'] ? 'Published' : 'Hidden' ?></small></div>
                            <a class="btn btn-sm btn-outline-dark" href="<?= e(url('edit', ['id' => $trip['id']])) ?>">Edit</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php elseif ($page === 'booking'): ?>
        <section class="container section-space">
            <a href="<?= e(url($admin ? 'admin' : ($agent ? 'assistance' : 'trips'))) ?>">Back to <?= $admin ? 'admin dashboard' : ($agent ? 'assigned requests' : 'my bookings') ?></a>
            <h1 class="mt-3"><?= e($booking['title']) ?></h1>
            <?php if ((int) $booking['total'] === 0): ?><p class="member-status member-status-succeeded">Complimentary Pro trip</p><?php endif; ?>
            <p class="text-secondary">Booking #<?= e($booking['id']) ?> · <?= e(ucfirst($booking['status'])) ?></p>
            <?php if ($admin): ?><p>Customer: <?= e($booking['name']) ?> (<?= e($booking['email']) ?>)</p><?php endif; ?>
            <p>Departure <?= e($booking['departure']) ?> · Travelers <?= e($booking['travelers']) ?> · <?= money($booking['total']) ?></p>
            <?php if ($tourPayment || $booking['canPay']): ?>
                <section class="surface p-3 mb-3">
                    <h2 class="h5">Tour payment</h2>
                    <?php if ($tourPayment): ?>
                        <p class="mb-2"><?= e(['succeeded' => 'Paid', 'processing' => 'Awaiting gateway confirmation', 'failed' => 'Last attempt declined'][$tourPayment['status']]) ?> · <?= e($tourPayment['currency'] . ' ' . $tourPayment['amount']) ?></p>
                        <p class="small text-break mb-2">Reference <?= e($tourPayment['transaction_id'] ?? $tourPayment['reference']) ?></p>
                    <?php endif; ?>
                    <?php if ($booking['canPay']): ?>
                        <?php if ($role === 'customer'): ?>
                            <a class="btn btn-primary" href="<?= e(url('checkout', ['id' => $booking['id']])) ?>">Pay for trip</a>
                        <?php else: ?><p class="mb-0">Awaiting customer payment.</p><?php endif; ?>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
            <?php if ($user['proExpiry']): ?>
                <p><a href="<?= e(url('assistance', ['topic' => 'booking', 'id' => $booking['id']])) ?>">Ask an agent about this booking</a></p>
            <?php endif; ?>
            <?php if ($booking['canEdit']): ?>
                <form method="post" class="surface p-4 mb-3">
                    <?php formFields('booking-update'); ?>
                    <h2 class="h4">Change booking request</h2>
                    <div class="row g-3 mb-3">
                        <div class="col-sm">
                            <label class="form-label" for="booking-departure">Departure</label>
                            <input type="date" class="form-control" id="booking-departure" name="departure"
                                min="<?= e(date('Y-m-d', strtotime('tomorrow'))) ?>" max="<?= e(date('Y-m-d', strtotime('+2 years'))) ?>"
                                value="<?= e($booking['departure']) ?>" required>
                        </div>
                        <div class="col-sm">
                            <label class="form-label" for="booking-travelers">Travelers</label>
                            <input type="number" class="form-control" id="booking-travelers" name="travelers" min="1" max="20"
                                value="<?= e($booking['travelers']) ?>" required>
                        </div>
                    </div>
                    <button class="btn btn-primary">Save changes</button>
                </form>
            <?php endif; ?>
            <div class="d-flex gap-2 flex-wrap">
                <?php if ($booking['canDecide']): ?>
                    <form method="post" class="d-flex gap-2">
                        <?php formFields('status'); ?>
                        <input type="hidden" name="booking" value="<?= e($booking['id']) ?>">
                        <button class="btn btn-primary" name="status" value="confirmed">Confirm</button>
                        <button class="btn btn-outline-danger" name="status" value="declined">Decline</button>
                    </form>
                <?php endif; ?>
                <?php if ($booking['canCancel']): ?>
                    <details>
                        <summary class="btn btn-outline-danger">Cancel booking</summary>
                        <form method="post" class="mt-2">
                            <?php formFields('booking-cancel'); ?>
                            <button class="btn btn-danger">Confirm cancellation</button>
                        </form>
                    </details>
                <?php endif; ?>
            </div>
            <h2 class="h4 mt-4">Booking history</h2>
            <div class="surface table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th scope="col">When</th><th scope="col">Action</th><th scope="col">Status</th>
                        <th scope="col">Departure</th><th scope="col">Travelers</th><th scope="col">Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($history as $event): ?>
                        <tr>
                            <td><?= e($event['created_at']) ?></td>
                            <td><?= e(ucfirst($event['action'])) ?><?= $event['actor_role'] ? ' · ' . e(ucfirst($event['actor_role'])) : '' ?></td>
                            <td><?= e(ucfirst($event['status'])) ?></td><td><?= e($event['departure']) ?></td>
                            <td><?= e($event['travelers']) ?></td><td><?= money($event['total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php elseif ($page === 'reports'): ?>
        <section class="container section-space">
            <a href="<?= e(url('admin')) ?>">Back to admin dashboard</a>
            <h1 class="mt-3">Reports</h1>
            <form method="get" class="d-flex flex-wrap align-items-end gap-3 mb-4">
                <input type="hidden" name="page" value="reports">
                <div><label for="report-from" class="form-label">Departure from</label>
                    <input class="form-control" type="date" id="report-from" name="from" value="<?= e($from) ?>"></div>
                <div><label for="report-to" class="form-label">Departure through</label>
                    <input class="form-control" type="date" id="report-to" name="to" value="<?= e($to) ?>"></div>
                <button class="btn btn-primary">Apply dates</button>
                <a class="btn btn-link" href="<?= e(url('reports')) ?>">Clear</a>
            </form>
            <?php if ($report): ?>
                <dl class="surface p-4 row g-3 mx-0">
                    <div class="col-sm"><dt>Bookings</dt><dd><?= e($report['summary']['bookings']) ?></dd></div>
                    <div class="col-sm"><dt>Customers with bookings</dt><dd><?= e($report['summary']['customers']) ?></dd></div>
                    <div class="col-sm"><dt>Confirmed booking value</dt><dd><?= money($report['summary']['confirmed_value']) ?></dd></div>
                    <div class="col-sm"><dt>Customer accounts (all dates)</dt><dd><?= e($report['directory']['customers']) ?>
                        (<?= e($report['directory']['retired']) ?> retired)</dd></div>
                </dl>
                <h2 class="h4">Booking status</h2>
                <dl class="surface p-4 row g-3 mx-0">
                    <?php foreach (BOOKING_STATUSES as $status): ?>
                        <div class="col-sm"><dt><?= e(ucfirst($status)) ?></dt><dd><?= e($report['statuses'][$status]) ?></dd></div>
                    <?php endforeach; ?>
                </dl>
                <h2 class="h4 mt-4">Bookings by package</h2>
                <?php if ($report['packages']): ?>
                    <div class="surface table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr><th scope="col">Package</th><th scope="col">Bookings</th><th scope="col">Customers</th>
                                <th scope="col">Confirmed value</th></tr></thead>
                            <tbody>
                            <?php foreach ($report['packages'] as $row): ?>
                                <tr><td><?= e($row['title']) ?></td><td><?= e($row['bookings']) ?></td><td><?= e($row['customers']) ?></td>
                                    <td><?= money($row['confirmed_value']) ?></td></tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?><p>No bookings match this date range.</p><?php endif; ?>
            <?php endif; ?>
        </section>
    <?php elseif ($page === 'customers'): ?>
        <section class="container section-space">
            <a href="<?= e(url('admin')) ?>">Back to admin dashboard</a>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                <h1>Customers</h1><a class="btn btn-primary" href="<?= e(url('customer')) ?>">Add customer</a>
            </div>
            <form method="get" class="mb-4">
                <input type="hidden" name="page" value="customers">
                <label for="customer-search" class="form-label">Search by name or email</label>
                <div class="d-flex flex-wrap gap-2">
                    <input class="form-control w-auto" id="customer-search" name="q" type="search"
                        value="<?= e($search) ?>" maxlength="254">
                    <button class="btn btn-primary">Search</button>
                    <?php if ($search !== ''): ?><a class="btn btn-link" href="<?= e(url('customers')) ?>">Clear</a><?php endif; ?>
                </div>
            </form>
            <?php if ($customers): ?>
                <div class="surface table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
                        <tbody>
                        <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td><?= e($customer['name']) ?></td><td><?= e($customer['email']) ?></td>
                                <td><?= $customer['active'] ? 'Active' : 'Retired' ?></td>
                                <td><a href="<?= e(url('customer', ['id' => $customer['id']])) ?>">Edit</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>No customers found.</p>
            <?php endif; ?>
            <?php if ($after || $nextCustomer !== null): ?>
                <nav class="d-flex gap-3 mt-3" aria-label="Customer pages">
                    <?php if ($after): ?><a href="<?= e(url('customers', ['q' => $search])) ?>">First page</a><?php endif; ?>
                    <?php if ($nextCustomer !== null): ?>
                        <a href="<?= e(url('customers', ['q' => $search, 'after' => $nextCustomer])) ?>">Next page</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </section>
    <?php elseif ($page === 'customer'): ?>
        <section class="container section-space narrow">
            <a href="<?= e(url('customers')) ?>">Back to customers</a>
            <h1 class="mt-3"><?= $customer['id'] ? 'Edit customer' : 'Add customer' ?></h1>
            <form method="post" class="surface p-4">
                <?php formFields('customer-save'); ?>
                <?php $showSubmitted = $error && field($_POST, 'action') === 'customer-save'; ?>
                <label for="customer-name" class="form-label">Name</label>
                <input class="form-control mb-3" id="customer-name" name="name" autocomplete="name" required maxlength="100"
                    value="<?= e($showSubmitted ? field($_POST, 'name') : $customer['name']) ?>">
                <label for="customer-email" class="form-label">Sign-in email</label>
                <input class="form-control mb-3" type="email" id="customer-email" name="email" required maxlength="254"
                    value="<?= e($showSubmitted ? field($_POST, 'email') : $customer['email']) ?>">
                <?php if ($customer['id']): ?>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="customer-email-confirmed" name="email_confirmed"
                            value="1" <?= $showSubmitted && field($_POST, 'email_confirmed') === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="customer-email-confirmed">I confirmed the new email with the customer</label>
                    </div>
                <?php endif; ?>
                <label for="customer-phone" class="form-label">Phone</label>
                <input class="form-control mb-3" type="tel" id="customer-phone" name="phone" maxlength="40"
                    value="<?= e($showSubmitted ? field($_POST, 'phone') : $customer['phone']) ?>">
                <label for="customer-address" class="form-label">Address</label>
                <textarea class="form-control mb-3" id="customer-address" name="address" maxlength="500" rows="2"><?= e($showSubmitted ? field($_POST, 'address') : $customer['address']) ?></textarea>
                <?php if (!$customer['id']): ?>
                    <label for="customer-password" class="form-label">Initial password</label>
                    <input class="form-control mb-3" type="password" id="customer-password" name="password" autocomplete="new-password"
                        minlength="10" maxlength="72" required>
                <?php endif; ?>
                <button class="btn btn-primary"><?= $customer['id'] ? 'Save changes' : 'Create customer' ?></button>
            </form>
            <?php if ($customer['id']): ?>
                <div class="surface p-4 mt-3">
                    <?php if ($customer['active']): ?>
                        <details>
                            <summary>Retire account</summary>
                            <p class="mt-2">The customer loses sign-in access. Their booking records stay in the system.</p>
                            <form method="post">
                                <?php formFields('customer-retire'); ?>
                                <button class="btn btn-outline-danger">Confirm retirement</button>
                            </form>
                        </details>
                    <?php else: ?>
                        <form method="post">
                            <?php formFields('customer-restore'); ?>
                            <p>This account is retired.</p>
                            <button class="btn btn-outline-dark">Restore sign-in access</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php elseif ($page === 'edit'): ?>
        <section class="container section-space narrow">
            <a href="<?= e(url('admin')) ?>">← Admin dashboard</a>
            <h1 class="mt-3"><?= e($titles[$page]) ?></h1>
            <form method="post" class="surface p-4">
                <?php formFields('package'); ?>
                <label for="title" class="form-label">Package title</label>
                <input class="form-control mb-3" id="title" name="title" value="<?= e($package['title'] ?? '') ?>" maxlength="120" required>
                <label for="destination" class="form-label">Destination</label>
                <select class="form-select mb-3" id="destination" name="destination" required>
                    <option value="">Choose a destination</option>
                    <?php foreach ($destinations as $destination): ?>
                        <option value="<?= e($destination['id']) ?>" <?= (int) ($package['destination_id'] ?? 0) === (int) $destination['id'] ? 'selected' : '' ?>><?= e($destination['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="type" class="form-label">Trip type</label>
                <select id="type" name="type" class="form-select mb-3"><?php typeOptions($package['trip_type'] ?? ''); ?></select>
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control mb-3" id="description" name="description" rows="4" maxlength="5000" required><?= e($package['description'] ?? '') ?></textarea>
                <label for="price" class="form-label">Price per person (₹)</label>
                <input type="number" class="form-control mb-3" id="price" name="price" min="1" max="10000000" value="<?= e($package['price'] ?? '') ?>" required>
                <label for="days" class="form-label">Duration (days)</label>
                <input type="number" class="form-control mb-3" id="days" name="days" min="1" max="90" value="<?= e($package['days'] ?? '') ?>" required>
                <div class="form-check mb-3">
                    <input type="checkbox" class="form-check-input" id="active" name="active" <?= ($package['active'] ?? true) ? 'checked' : '' ?>>
                    <label for="active" class="form-check-label">Publish package</label>
                </div>
                <button class="btn btn-primary">Save package</button>
            </form>
        </section>
    <?php else: ?>
        <section class="container section-space">
            <h1><?= e($titles[$page]) ?></h1>
            <p><?= $page === 'database' ? 'Start MySQL, import schema.sql, and check the database settings in config.local.php.' : 'This page or trip is currently unavailable.' ?></p>
            <a href="<?= e(url()) ?>">Back to exploring</a>
        </section>
    <?php endif; ?>
</main>
<footer class="site-footer mt-auto"><div class="container py-4">Roamwell <span class="text-secondary">· Travel across India</span></div></footer>
</body>
</html>
