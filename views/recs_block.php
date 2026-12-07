<?php
/** Блок «Рекомендуем». Перед подключением нужна переменная $recs из recommended_hostels(). */
?>
<?php if ($recs !== []): ?>
<section>
    <div class="section-head">
        <h2><?= e(t('rec_title')) ?></h2>
    </div>
    <div class="cards">
        <?php foreach ($recs as $h): ?>
            <article class="hcard">
                <div class="hcard-head">
                    <h3><a href="<?= e(url('hostel.php?id=' . (int) $h['id'])) ?>"><?= e($h['name']) ?></a></h3>
                    <?php if ($h['overall'] !== null): ?>
                        <span class="rating-chip"><?= e(number_format((float) $h['overall'], 1, '.', '')) ?><small><?= e(t('rating_of_ten')) ?></small></span>
                    <?php endif; ?>
                </div>
                <p class="hint"><?= e($h['address']) ?></p>
                <?php if ($h['min_price'] !== null): ?>
                    <p class="price"><?= e(number_format((float) $h['min_price'], 0, '.', ' ')) ?> <?= e(t('som')) ?>
                        <span><?= e(t('per_night')) ?></span></p>
                <?php endif; ?>
                <span class="reason-tag"><?= e(t($h['reason'])) ?></span>
                <a class="btn secondary" href="<?= e(url('hostel.php?id=' . (int) $h['id'])) ?>"><?= e(t('search_show')) ?></a>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
