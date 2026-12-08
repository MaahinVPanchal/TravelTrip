<?php if ($page === 'membership'): ?>
<section class="container section-space member-page">
    <header class="member-heading">
        <h1>Membership plans</h1>
        <?php if (($user['role'] ?? '') === 'customer'): ?>
            <div class="member-account">
                <strong><?= $user['proExpiry'] ? 'Pro active' : 'Standard active' ?></strong>
                <?php if ($user['proExpiry']): ?>
                    <span>Through <?= e(date('j M Y, g:i a', strtotime($user['proExpiry']))) ?> IST</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </header>
    <div class="row g-3">
        <?php foreach ($plans as $plan): ?>
            <div class="col-md-6"><article class="surface member-plan <?= $plan['code'] === 'pro' ? 'member-plan-pro' : '' ?>">
                <h2><?= e($plan['name']) ?></h2>
                <?php if ($plan['code'] === 'pro'): ?>
                    <?php if (isset($plan['amount'])): ?><p class="member-price"><strong><?= e($plan['currency'] . ' ' . $plan['amount']) ?></strong><span> / <?= e($plan['duration_days']) ?> days</span></p><?php endif; ?>
                    <ul class="member-benefits"><li>Everything in Standard</li><li>Surprise Destination</li><li>Travel-agent help with bookings, services, and destination planning</li></ul>
                    <div class="member-actions">
                        <?php if (!$user): ?>
                            <a class="btn member-cta" href="<?= e(url('login')) ?>">Sign in to try Pro</a>
                        <?php elseif ($user['role'] === 'customer'): ?>
                            <a class="btn member-cta" href="<?= e(url('checkout')) ?>"><?= $user['proExpiry'] ? 'Renew Pro' : 'Upgrade to Pro' ?></a>
                            <?php if ($user['proExpiry']): ?><a href="<?= e(url('assistance')) ?>">Request agent help</a><?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <p class="member-price"><strong>Free</strong><span> / no expiry</span></p>
                    <ul class="member-benefits"><li>Browse tour packages</li><li>Book trips and manage your requests</li><li>Check weather and save packing lists</li></ul>
                <?php endif; ?>
            </article></div>
        <?php endforeach; ?>
    </div>
    <?php if ($payments): ?>
        <section class="member-history">
            <h2>Recent test payments</h2>
            <div class="surface table-responsive"><table class="table align-middle mb-0">
                <thead><tr><th scope="col">Date (IST)</th><th scope="col">Amount</th><th scope="col">Status</th><th scope="col">Transaction ID or reference</th></tr></thead>
                <tbody><?php foreach ($payments as $payment): ?>
                    <tr><td><?= e(date('j M Y, g:i a', strtotime($payment['created_at']))) ?></td><td><?= e($payment['currency'] . ' ' . $payment['amount']) ?></td><td><span class="member-status member-status-<?= e($payment['status']) ?>"><?= e(ucfirst($payment['status'])) ?></span></td><td class="font-monospace"><?= e($payment['transaction_id'] ?? $payment['reference']) ?></td></tr>
                <?php endforeach; ?></tbody>
            </table></div>
        </section>
    <?php endif; ?>
</section>
<?php else: ?>
<section class="container section-space member-page">
    <header class="member-heading"><h1>Travel-agent assistance</h1></header>
    <?php if ($user['role'] === 'admin'): ?>
        <details class="surface member-disclosure mb-4" <?= $error ? 'open' : '' ?>>
            <summary>Manage agent accounts <span><?= e(count($agents)) ?></span></summary>
        <form method="post" class="member-disclosure-body">
            <?php formFields('agent-create'); ?>
            <h2 class="h4">Create agent account</h2>
            <div class="row g-3">
                <label class="col-md">Name<input class="form-control" name="name" maxlength="100" required></label>
                <label class="col-md">Email<input class="form-control" type="email" name="email" maxlength="254" required></label>
                <label class="col-md">Password<input class="form-control" type="password" name="password" minlength="10" maxlength="72" autocomplete="new-password" required></label>
            </div>
            <button class="btn btn-primary mt-3">Create agent</button>
            <?php if ($agents): ?><ul class="mt-3 mb-0"><?php foreach ($agents as $agentAccount): ?>
                <li><?= e($agentAccount['name']) ?> · <?= e($agentAccount['email']) ?></li>
            <?php endforeach; ?></ul><?php endif; ?>
        </form>
        </details>
    <?php elseif ($user['role'] === 'customer'): ?>
        <?php if ($user['proExpiry']): ?>
            <details class="surface member-disclosure mb-4" <?= !$requests || $assistanceTopic || $error ? 'open' : '' ?>>
                <summary>New request</summary>
            <form method="post" class="member-disclosure-body">
                <?php formFields('assistance-request'); ?>
                <label class="d-block mb-3">Topic<select class="form-select" name="topic">
                    <?php foreach (ASSISTANCE_TOPICS as $code => $label): ?>
                        <option value="<?= e($code) ?>" <?= $code === $assistanceTopic ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select></label>
                <label class="d-block mb-3">Booking (optional)<select class="form-select" name="booking">
                    <option value="">Select a booking</option>
                    <?php foreach ($assistanceBookings as $row): ?>
                        <option value="<?= e($row['id']) ?>" <?= (int) $row['id'] === $id ? 'selected' : '' ?>><?= e($row['title']) ?> · <?= e($row['departure']) ?></option>
                    <?php endforeach; ?>
                </select></label>
                <label class="d-block mb-3">What do you need help with?<textarea class="form-control" name="details" maxlength="2000" required></textarea></label>
                <button class="btn btn-primary">Send request</button>
            </form>
            </details>
        <?php else: ?>
            <p><a href="<?= e(url('membership')) ?>">Get Pro to start a request</a></p>
        <?php endif; ?>
    <?php endif; ?>
    <h2 class="h4"><?= ['admin' => 'Customer requests', 'agent' => 'Assigned requests', 'customer' => 'Your requests'][$user['role']] ?></h2>
    <?php if (!$requests): ?><p class="surface member-empty">No requests yet.</p><?php endif; ?>
    <?php foreach ($requests as $item): ?>
        <article class="surface member-request mb-3">
            <div class="member-request-heading"><h3><?= e(ASSISTANCE_TOPICS[$item['topic']]) ?> <small>#<?= e($item['id']) ?></small></h3><span class="member-status member-status-<?= e($item['status']) ?>"><?= e(ucfirst($item['status'])) ?></span></div>
            <p class="text-secondary"><?= $user['role'] !== 'customer' ? e($item['customer_name']) . ' · ' : '' ?><?= e($item['agent_name'] ?? 'Awaiting assignment') ?></p>
            <p class="text-break"><?= e($item['details']) ?></p>
            <?php if ($item['booking_id']): ?>
                <?php if ($user['role'] === 'agent' && $item['status'] !== 'open'): ?>
                    <p>Booking #<?= e($item['booking_id']) ?></p>
                <?php else: ?>
                    <p><a href="<?= e(url('booking', ['id' => $item['booking_id']])) ?>">Open booking #<?= e($item['booking_id']) ?></a></p>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($item['response']): ?><p class="member-reply text-break"><strong>Agent response</strong><br><?= e($item['response']) ?></p><?php endif; ?>
            <?php if ($item['status'] === 'open' && $user['role'] === 'admin' && $agents): ?>
                <form method="post">
                    <?php formFields('assistance-assign'); ?>
                    <input type="hidden" name="request" value="<?= e($item['id']) ?>">
                    <label class="d-block mb-2">Agent<select class="form-select" name="agent" required>
                        <option value="" disabled <?= !$item['agent_id'] ? 'selected' : '' ?>>Choose an agent</option>
                        <?php foreach ($agents as $agentAccount): ?>
                            <option value="<?= e($agentAccount['id']) ?>" <?= (int) $agentAccount['id'] === (int) $item['agent_id'] ? 'selected' : '' ?>><?= e($agentAccount['name']) ?> · <?= e($agentAccount['email']) ?></option>
                        <?php endforeach; ?>
                    </select></label>
                    <button class="btn btn-outline-dark">Assign agent</button>
                </form>
            <?php elseif ($item['status'] === 'open' && $user['role'] === 'agent'): ?>
                <form method="post">
                    <?php formFields('assistance-resolve'); ?>
                    <input type="hidden" name="request" value="<?= e($item['id']) ?>">
                    <label class="d-block mb-2">Response<textarea class="form-control" name="response" maxlength="2000" required></textarea></label>
                    <button class="btn btn-primary">Send response and resolve</button>
                </form>
                <?php if ($item['topic'] === 'booking' && !$item['booking_id'] && $agentPackages): ?>
                    <details class="mt-3">
                        <summary>Create a booking for this customer</summary>
                        <form method="post" class="mt-2">
                            <?php formFields('assistance-book'); ?>
                            <input type="hidden" name="request" value="<?= e($item['id']) ?>">
                            <div class="row g-2">
                                <label class="col-md">Package<select class="form-select" name="package" required>
                                    <option value="" selected disabled>Choose a package</option>
                                    <?php foreach ($agentPackages as $trip): ?>
                                        <option value="<?= e($trip['id']) ?>"><?= e($trip['title']) ?></option>
                                    <?php endforeach; ?>
                                </select></label>
                                <label class="col-md">Departure<input class="form-control" name="departure" type="date" min="<?= e($minDeparture) ?>" max="<?= e($maxDeparture) ?>" required></label>
                                <label class="col-md">Travelers<input class="form-control" name="travelers" type="number" min="1" max="20" value="1" required></label>
                            </div>
                            <button class="btn btn-outline-dark mt-2">Create booking request</button>
                        </form>
                    </details>
                <?php endif; ?>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
<?php endif; ?>
