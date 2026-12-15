<?php
/** Блок «Рекомендуем». Перед подключением нужна переменная $recs из recommended_hostels(). */
require_once __DIR__ . '/../src/hostels.php';
require_once __DIR__ . '/../src/menu.php';
?>
<?php if ($recs !== []): ?>
<section>
    <div class="section-head">
        <h2><?= e(t('rec_title')) ?></h2>
        <a class="section-link" href="<?= e(url('search.php')) ?>"><?= e(t('home_browse')) ?> &rarr;</a>
    </div>
    <div class="cards">
        <?php foreach ($recs as $h): ?>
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

                    <span class="reason-tag"><?= e(t($h['reason'])) ?></span>
                    <a class="btn secondary" href="<?= e($link) ?>"><?= e(t('search_show')) ?></a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
