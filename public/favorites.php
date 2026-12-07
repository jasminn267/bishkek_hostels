<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/bookings.php';
require_once __DIR__ . '/../src/reviews.php';
start_session();

$guest = require_role('user');
$items = favorites_list((int) $guest['id']);

$pageTitle = t('favorites_title');
require __DIR__ . '/../views/header.php';
?>
<h1><?= e(t('favorites_title')) ?></h1>

<?php if ($items === []): ?>
    <div class="card"><p><?= e(t('favorites_empty')) ?></p></div>
<?php endif; ?>

<?php foreach ($items as $h): ?>
    <div class="card">
        <h2><?= e($h['name']) ?></h2>
        <p class="hint">
            <?= e($h['address']) ?>
            <?php if ($h['min_price'] !== null): ?>
                · <?= e(t('search_from_price')) ?> <?= e(number_format((float) $h['min_price'], 0, '.', ' ')) ?> <?= e(t('som')) ?>
            <?php endif; ?>
        </p>
        <?php $rating = hostel_rating((int) $h['id']); ?>
        <p class="hint">
            <?php if ($rating['overall'] === null): ?>
                <?= e(t('rating_none')) ?>
            <?php else: ?>
                <?= e(t('rating_title')) ?>: <?= e(number_format($rating['overall'], 1, '.', '')) ?> / 10 · <?= e(t('rating_count')) ?>: <?= (int) $rating['reviews'] ?>
            <?php endif; ?>
        </p>
        <a class="btn secondary" href="<?= e(url('hostel.php?id=' . (int) $h['id'])) ?>"><?= e(t('search_show')) ?></a>
    </div>
<?php endforeach; ?>
<?php require __DIR__ . '/../views/footer.php'; ?>
