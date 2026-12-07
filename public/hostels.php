<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/hostels.php';
require_once __DIR__ . '/../src/reviews.php';
start_session();

$owner = require_role('owner');
$hostels = owner_hostels((int) $owner['id']);

$pageTitle = t('hostels_title');
require __DIR__ . '/../views/header.php';
?>
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
    <h1><?= e(t('hostels_title')) ?></h1>
    <a class="btn" href="<?= e(url('hostel_edit.php')) ?>"><?= e(t('hostel_add')) ?></a>
</div>

<?php if ($hostels === []): ?>
    <div class="card"><p><?= e(t('hostels_empty')) ?></p></div>
<?php endif; ?>

<?php foreach ($hostels as $h): ?>
    <div class="card">
        <h2><?= e($h['name']) ?></h2>
        <p class="hint"><?= e($h['address']) ?></p>
        <p>
            <?php if ((int) $h['is_published'] === 1): ?>
                <span class="badge verified"><?= e(t('hostel_published')) ?></span>
                <?php if ($owner['status'] !== 'verified'): ?>
                    <span class="hint"><?= e(t('hostel_wait_verify')) ?></span>
                <?php endif; ?>
            <?php else: ?>
                <span class="badge pending"><?= e(t('hostel_hidden')) ?></span>
            <?php endif; ?>
        </p>
        <p class="hint"><?= e(t('photos_label')) ?>: <?= (int) $h['photos'] ?>/<?= MAX_PHOTOS ?></p>
        <?php $rating = hostel_rating((int) $h['id']); ?>
        <p class="hint">
            <?php if ($rating['overall'] === null): ?>
                <?= e(t('rating_none')) ?>
            <?php else: ?>
                <?= e(t('rating_title')) ?>: <?= e(number_format($rating['overall'], 1, '.', '')) ?> / 10 · <?= e(t('rating_count')) ?>: <?= (int) $rating['reviews'] ?>
            <?php endif; ?>
        </p>
        <a class="btn secondary" href="<?= e(url('hostel_edit.php?id=' . (int) $h['id'])) ?>"><?= e(t('hostel_edit_btn')) ?></a>
        <a class="btn secondary" href="<?= e(url('owner_reviews.php?hostel_id=' . (int) $h['id'])) ?>"><?= e(t('owner_reviews_btn')) ?></a>
        <a class="btn secondary" href="<?= e(url('owner_reports.php?hostel_id=' . (int) $h['id'])) ?>"><?= e(t('report_btn')) ?></a>
    </div>
<?php endforeach; ?>
<?php require __DIR__ . '/../views/footer.php'; ?>
