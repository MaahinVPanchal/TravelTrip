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
    'admin' => 'Admin dashboard', 'customers' => 'Customers', 'customer' => 'Edit customer',
    'edit' => $id ? 'Edit package' : 'Add package',
    'missing' => 'Page unavailable', 'database' => 'Database setup',
];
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
    <nav class="container d-flex align-items-center justify-content-between py-3 gap-3 flex-wrap" aria-label="Main navigation">
        <a class="brand" href="<?= e(url()) ?>">Roamwell<span>.</span></a>
        <div class="nav-links d-flex gap-3 gap-md-4 align-items-center flex-wrap">
            <a href="<?= e(url()) ?>">Explore trips</a>
            <a href="<?= e(url('surprise')) ?>">Surprise Destination</a>
            <?php if ($user): ?>
                <a href="<?= e(url('trips')) ?>">My bookings</a>
                <?php if ($user['role'] === 'admin'): ?><a href="<?= e(url('admin')) ?>">Admin</a><?php endif; ?>
                <div class="small lh-sm">
                    <div class="fw-semibold"><?= $user['role'] === 'admin' ? 'Administrator' : 'Customer' ?></div>
                    <div class="text-secondary text-break"><?= e($user['email']) ?></div>
                </div>
                <form method="post" action="<?= e(url()) ?>">
                    <?php formFields('logout'); ?>
                    <button class="btn btn-sm btn-outline-dark">Sign out</button>
                </form>
            <?php else: ?>
                <a class="btn btn-sm btn-outline-dark" href="<?= e(url('login')) ?>">Sign in</a>
            <?php endif; ?>
        </div>
    </nav>
</header>
<main>
    <?php if ($error || $flash): ?>
        <div class="container pt-3">
            <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
            <?php if ($flash): ?><div class="alert alert-success" role="status"><?= e($flash) ?></div><?php endif; ?>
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

    <?php if (in_array($page, ['home', 'surprise'], true)): ?>
        <section class="container section-space" id="packages">
            <?php if ($page === 'surprise'): ?>
                <h1>Surprise Destination</h1>
                <p class="text-secondary">Choose your trip style and budget per person to reveal a matching getaway.</p>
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
                        <?php if ($user): ?>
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
                <a class="btn btn-outline-dark mt-3" href="<?= e(url('customers')) ?>">Customers</a>
                <h2 class="h4 mt-4">Booking requests</h2>
            <?php endif; ?>
            <?php if ($bookings): ?>
                <div class="surface table-responsive mt-3">
                    <table class="table align-middle mb-0">
                        <thead><tr><th scope="col">Trip</th><?php if ($page === 'admin'): ?><th scope="col">Customer</th><?php endif; ?>
                        <th scope="col">Departure</th><th scope="col">Travelers</th><th scope="col">Total</th><th scope="col">Status</th>
                        <?php if ($page === 'admin'): ?><th scope="col">Decision</th><?php endif; ?></tr></thead>
                        <tbody>
                        <?php foreach ($bookings as $booking): ?>
                            <tr>
                                <td><?= e($booking['title']) ?> <small class="text-secondary">#<?= e($booking['id']) ?></small></td>
                                <?php if ($page === 'admin'): ?><td><?= e($booking['name']) ?><br><small><?= e($booking['email']) ?></small></td><?php endif; ?>
                                <td><?= e($booking['departure']) ?></td><td><?= e($booking['travelers']) ?></td>
                                <td><?= money($booking['total']) ?></td>
                                <td><span class="booking-status status-<?= e($booking['status']) ?>"><?= e(ucfirst($booking['status'])) ?></span></td>
                                <?php if ($page === 'admin'): ?>
                                    <td>
                                        <?php if ($booking['status'] === 'pending' && $booking['departure'] > date('Y-m-d')): ?>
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
                <p class="surface p-4 mt-3">There are no booking requests yet.</p>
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
    <?php elseif ($page === 'customers'): ?>
        <section class="container section-space">
            <a href="<?= e(url('admin')) ?>">Back to admin dashboard</a>
            <h1 class="mt-3">Customers</h1>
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
                        <thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Action</th></tr></thead>
                        <tbody>
                        <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td><?= e($customer['name']) ?></td><td><?= e($customer['email']) ?></td>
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
            <h1 class="mt-3">Edit customer</h1>
            <form method="post" class="surface p-4">
                <?php formFields('customer-name'); ?>
                <p><?= e($customer['email']) ?></p>
                <label for="customer-name" class="form-label">Customer name</label>
                <input class="form-control mb-3" id="customer-name" name="name" required maxlength="100"
                    value="<?= e($error ? field($_POST, 'name') : $customer['name']) ?>">
                <button class="btn btn-primary">Save name</button>
            </form>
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
