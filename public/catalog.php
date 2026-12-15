<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/hostels.php';
require_once __DIR__ . '/../src/menu.php';
start_session();

$allowed = ['rating', 'price', 'name'];
$sort    = (string) ($_GET['sort'] ?? 'rating');
if (!in_array($sort, $allowed, true)) {
    $sort = 'rating';
}

$hostels = catalog_hostels($sort);

$pageTitle = t('catalog_title');
require __DIR__ . '/../views/header.php';
?>
<div class="section-head">
    <div>
        <h1><?= e(t('catalog_title')) ?></h1>
        <p class="hint"><?= e(t('catalog_sub')) ?>: <?= count($hostels) ?></p>
    </div>

    <form method="get" class="inline sort-form">
        <label for="sort" class="hint"><?= e(t('catalog_sort')) ?></label>
        <select id="sort" name="sort" onchange="this.form.submit()">
            <option value="rating"<?= $sort === 'rating' ? ' selected' : '' ?>><?= e(t('catalog_sort_rating')) ?></option>
            <option value="price"<?= $sort === 'price' ? ' selected' : '' ?>><?= e(t('catalog_sort_price')) ?></option>
            <option value="name"<?= $sort === 'name' ? ' selected' : '' ?>><?= e(t('catalog_sort_name')) ?></option>
        </select>
        <noscript><button class="link" type="submit">OK</button></noscript>
    </form>
</div>

<p class="hint catalog-note"><?= e(t('catalog_hint')) ?></p>

<div class="cards">
    <?php foreach ($hostels as $h): ?>
        <?php
        $cover = hostel_cover((int) $h['id']);
        $food  = menu_min_price((int) $h['id']);
        $link  = url('hostel.php?id=' . (int) $h['id']);
        ?>
        <article class="hcard">
            <a class="hcard-photo" href="<?= e($link) ?>" tabindex="-1" aria-hidden="true">
                <?php if ($cover !== null): ?>
                    <img src="<?= e(photo_url($cover)) ?>" alt="" loading="lazy">
                <?php endif; ?>
                <?php if ($h['overall'] !== null): ?>
                    <span class="rating-chip on-photo"><?= e(number_format((float) $h['overall'], 1, '.', '')) ?><small><?= e(t('rating_of_ten')) ?></small></span>
                <?php endif; ?>
            </a>

            <div class="hcard-body">
                <h3><a href="<?= e($link) ?>"><?= e($h['name']) ?></a></h3>
                <p class="hint"><?= e($h['address']) ?></p>

                <div class="hcard-meta">
                    <?php if ($h['min_price'] !== null): ?>
                        <p class="price"><?= e(number_format((float) $h['min_price'], 0, '.', ' ')) ?> <?= e(t('som')) ?>
                            <span><?= e(t('per_night')) ?></span></p>
                    <?php endif; ?>
                    <?php if ($food !== null): ?>
                        <span class="food-tag"><?= e(t('menu_from')) ?> <?= e(number_format($food, 0, '.', ' ')) ?> <?= e(t('som')) ?></span>
                    <?php endif; ?>
                </div>

                <p class="hint catalog-beds">
                    <?= e(t('catalog_beds')) ?>: <?= (int) $h['beds'] ?>
                    <?php if ((int) $h['reviews'] > 0): ?>
                        &middot; <?= e(t('catalog_reviews')) ?>: <?= (int) $h['reviews'] ?>
                    <?php endif; ?>
                </p>

                <?php if ($h['phone'] !== null && $h['phone'] !== ''): ?>
                    <p class="phone">
                        <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) $h['phone'])) ?>"><?= e($h['phone']) ?></a>
                    </p>
                <?php endif; ?>

                <a class="btn secondary" href="<?= e($link) ?>"><?= e(t('search_show')) ?></a>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<?php require __DIR__ . '/../views/footer.php'; ?>
