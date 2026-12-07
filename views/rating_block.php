<?php
/** Блок рейтинга хостела. Перед подключением нужна переменная $rating из hostel_rating(). */
?>
<section class="card">
    <h2><?= e(t('rating_title')) ?></h2>
    <?php if ($rating['overall'] === null): ?>
        <p class="hint"><?= e(t('rating_none')) ?></p>
    <?php else: ?>
        <p>
            <span class="rating-big"><?= e(number_format($rating['overall'], 1, '.', '')) ?></span>
            <span class="rating-of">/ 10 &middot; <?= e(t('rating_count')) ?>: <?= (int) $rating['reviews'] ?></span>
        </p>
        <div class="rate-bars">
            <?php foreach (REVIEW_PARAMS as $param): ?>
                <?php if (isset($rating['by_param'][$param])): ?>
                    <?php $value = (float) $rating['by_param'][$param]; ?>
                    <div class="rate-row">
                        <span class="rate-name"><?= e(t('review_param_' . $param)) ?></span>
                        <span class="rate-bar"><span class="rate-fill" style="width:<?= e((string) ($value * 10)) ?>%"></span></span>
                        <span class="rate-val"><?= e(number_format($value, 1, '.', '')) ?></span>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
