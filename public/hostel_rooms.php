<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/rooms.php';
start_session();

$owner = require_role('owner');

$hostelId = (int) ($_GET['hostel_id'] ?? 0);
$hostel = find_owned_hostel((int) $owner['id'], $hostelId);
if ($hostel === null) {
    flash('error', t('error_not_found'));
    redirect('hostels.php');
}

$rooms = hostel_rooms($hostelId);

$pageTitle = t('rooms_title');
require __DIR__ . '/../views/header.php';
?>
<p><a href="<?= e(url('hostel_edit.php?id=' . $hostelId)) ?>">&larr; <?= e($hostel['name']) ?></a></p>

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
    <h1><?= e(t('rooms_title')) ?></h1>
    <a class="btn" href="<?= e(url('room_edit.php?hostel_id=' . $hostelId)) ?>"><?= e(t('room_add_title')) ?></a>
</div>

<?php if ($rooms === []): ?>
    <div class="card"><p><?= e(t('rooms_empty')) ?></p></div>
<?php endif; ?>

<?php foreach ($rooms as $r): ?>
    <div class="card">
        <h2><?= e(t('room_number')) ?> <?= e($r['number']) ?></h2>
        <p class="hint">
            <?= e(t('type_' . $r['type'])) ?> ·
            <?= (int) $r['beds'] ?> <?= e(t('room_beds_short')) ?> ·
            <?= e(t('gender_' . $r['gender'])) ?> ·
            <?= e(number_format((float) $r['price_per_night'], 0, '.', ' ')) ?> <?= e(t('som')) ?>
        </p>
        <p class="hint">
            <?= $r['non_smoking'] ? e(t('room_non_smoking')) . ' · ' : '' ?>
            <?= $r['pets_allowed'] ? e(t('room_pets')) . ' · ' : '' ?>
            <?= $r['wheelchair_access'] ? e(t('room_wheelchair')) : '' ?>
        </p>
        <a class="btn secondary" href="<?= e(url('room_edit.php?hostel_id=' . $hostelId . '&id=' . (int) $r['id'])) ?>"><?= e(t('hostel_edit_btn')) ?></a>
    </div>
<?php endforeach; ?>
<?php require __DIR__ . '/../views/footer.php'; ?>
