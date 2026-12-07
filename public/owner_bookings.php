<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/reviews.php';
start_session();

$owner = require_role('owner');
$hostelId = (int) ($_GET['hostel_id'] ?? 0);
$hostel = find_owned_hostel((int) $owner['id'], $hostelId);
if ($hostel === null) {
    flash('error', t('error_not_found'));
    redirect('hostels.php');
}

$bookings = owner_hostel_bookings((int) $owner['id'], $hostelId);
$today = date('Y-m-d');

$pageTitle = t('owner_bookings_title');
require __DIR__ . '/../views/header.php';
?>
<p><a href="<?= e(url('hostel_edit.php?id=' . $hostelId)) ?>">&larr; <?= e($hostel['name']) ?></a></p>
<h1><?= e(t('owner_bookings_title')) ?></h1>

<?php if ($bookings === []): ?>
    <div class="card"><p><?= e(t('owner_bookings_empty')) ?></p></div>
<?php endif; ?>

<?php foreach ($bookings as $b): ?>
    <div class="card">
        <h2><?= e($b['guest_name']) ?></h2>
        <p class="hint">
            <?= e(t('room_number')) ?> <?= e($b['room_number']) ?> ·
            <?= e($b['check_in']) ?> → <?= e($b['check_out']) ?> ·
            <?= e(t('pay_' . $b['payment_method'])) ?>
            <?php if ($b['guest_phone']): ?> · <?= e($b['guest_phone']) ?><?php endif; ?>
        </p>

        <?php
        $stayStatus = $b['stay_status'];
        $state = $stayStatus === 'active' ? 'stay_active' : ($stayStatus === 'closed' ? 'stay_closed' : 'stay_none');
        ?>
        <p><span class="badge"><?= e(t($state)) ?></span>
            <span class="badge"><?= e(t($b['review_id'] ? 'review_has' : 'review_none')) ?></span>
        </p>

        <div class="radios">
            <?php if ($stayStatus === null && $b['check_in'] <= $today): ?>
                <form method="post" action="<?= e(url('owner_stay_action.php')) ?>" class="inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="checkin">
                    <input type="hidden" name="hostel_id" value="<?= $hostelId ?>">
                    <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                    <button class="btn" type="submit"><?= e(t('owner_checkin_btn')) ?></button>
                </form>
            <?php endif; ?>

            <?php if ($stayStatus === 'active'): ?>
                <form method="post" action="<?= e(url('owner_stay_action.php')) ?>" class="inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="checkout">
                    <input type="hidden" name="hostel_id" value="<?= $hostelId ?>">
                    <input type="hidden" name="stay_id" value="<?= (int) $b['stay_id'] ?>">
                    <button class="btn secondary" type="submit"><?= e(t('owner_checkout_btn')) ?></button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>
<?php require __DIR__ . '/../views/footer.php'; ?>
