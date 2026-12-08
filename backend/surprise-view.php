<?php
$nextSpin = null;
foreach ($rewards as $candidate) {
    if (!$candidate['prize_title']) {
        $nextSpin = $candidate;
        break;
    }
}
?>
<div class="surprise-stage">
    <div class="surprise-wheel-box<?= $selectedReward ? ' surprise-revealed' : '' ?>" aria-hidden="true">
        <div class="surprise-pointer"></div><div class="surprise-wheel"><span>✦</span></div>
    </div>
    <div class="surprise-stage-content">
        <h2>Spin for your next trip</h2>
        <?php if ($nextSpin): ?>
            <p>Your payment for <?= e($nextSpin['title']) ?> unlocked a free trip for one traveler.</p>
            <form method="post">
                <?php formFields('surprise-spin'); ?>
                <input type="hidden" name="source" value="<?= e($nextSpin['id']) ?>">
                <button class="btn btn-sun">Spin the wheel</button>
            </form>
        <?php elseif (!$rewards): ?>
            <p>Pay for an approved tour to unlock a free trip for one traveler with Pro.</p>
            <a class="btn btn-sun" href="<?= e(url('trips')) ?>">My bookings</a>
        <?php endif; ?>
    </div>
</div>
<?php foreach ($rewards as $reward): ?>
    <?php if (!$reward['prize_title']) continue; ?>
    <article class="surface surprise-reward" id="reward-<?= e($reward['id']) ?>">
        <?php if ($reward['prize_image']): ?>
            <img src="<?= e($reward['prize_image']) ?>" width="320" height="220" alt="" loading="lazy">
        <?php endif; ?>
        <div>
            <p class="meta mb-1">Reward from <?= e($reward['title']) ?> · Booking #<?= e($reward['id']) ?></p>
            <h3><?= e($reward['prize_title']) ?></h3>
            <p><?= e($reward['prize_destination']) ?> · <?= e($reward['prize_days']) ?> days · ₹0 for one traveler</p>
            <?php if ($reward['reward_booking_id']): ?>
                <a href="<?= e(url('booking', ['id' => $reward['reward_booking_id']])) ?>">View complimentary booking</a>
            <?php else: ?>
                <form method="post">
                    <input type="hidden" name="source" value="<?= e($reward['id']) ?>">
                    <?php formFields('surprise-reserve'); ?>
                    <label class="form-label">Departure
                        <input class="form-control mt-1" type="date" name="departure" min="<?= date('Y-m-d', strtotime('tomorrow')) ?>"
                               max="<?= date('Y-m-d', strtotime('+2 years')) ?>" required>
                    </label>
                    <button class="btn btn-primary ms-2">Request free trip</button>
                </form>
            <?php endif; ?>
        </div>
    </article>
<?php endforeach; ?>
