<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/bookings.php';
start_session();

$guest = require_role('user');
$bookings = user_bookings((int) $guest['id']);
$today = date('Y-m-d');

$pageTitle = t('bookings_title');
require __DIR__ . '/../views/header.php';
?>
<h1><?= e(t('bookings_title')) ?></h1>

<?php if ($bookings === []): ?>
    <div class="card"><p><?= e(t('bookings_empty')) ?></p></div>
<?php endif; ?>

<?php foreach ($bookings as $b): ?>
    <div class="card">
        <h2><?= e($b['hostel_name']) ?></h2>
        <p class="hint">
            <?= e(t('room_number')) ?> <?= e($b['room_number']) ?> ·
            <?= e($b['check_in']) ?> → <?= e($b['check_out']) ?> ·
            <?= e(number_format((float) $b['amount'], 0, '.', ' ')) ?> <?= e(t('som')) ?> ·
            <?= e(t('pay_' . $b['payment_method'])) ?>
        </p>
        <p>
            <span class="badge <?= $b['status'] === 'confirmed' ? 'verified' : 'rejected' ?>">
                <?= e(t('booking_status_' . $b['status'])) ?>
            </span>
        </p>
        <?php if ($b['stay_status'] === 'closed'): ?>
            <p><a class="btn secondary" href="<?= e(url('review.php?stay_id=' . (int) $b['stay_id'])) ?>"><?= e(t($b['review_id'] ? 'review_edit_btn' : 'review_leave_btn')) ?></a></p>
        <?php endif; ?>
        <?php if ($b['status'] === 'confirmed' && $b['check_in'] > $today): ?>
            <form method="post" action="<?= e(url('booking_cancel.php')) ?>"
                  onsubmit="return confirm('<?= e(t('booking_cancel_confirm')) ?>');">
                <?= csrf_field() ?>
                <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                <button class="btn secondary" type="submit"><?= e(t('booking_cancel_btn')) ?></button>
            </form>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
<?php require __DIR__ . '/../views/footer.php'; ?>
