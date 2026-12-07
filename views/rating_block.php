<?php
/** Блок рейтинга хостела. Перед подключением нужна переменная $rating из hostel_rating(). */
?>
<div class="card">
    <h2><?= e(t('rating_title')) ?></h2>
    <?php if ($rating['overall'] === null): ?>
        <p class="hint"><?= e(t('rating_none')) ?></p>
    <?php else: ?>
        <p><strong style="font-size:1.6em"><?= e(number_format($rating['overall'], 1, '.', '')) ?></strong> / 10
           · <?= e(t('rating_count')) ?>: <?= (int) $rating['reviews'] ?></p>
        <?php foreach (REVIEW_PARAMS as $param): ?>
            <?php if (isset($rating['by_param'][$param])): ?>
                <p class="hint"><?= e(t('review_param_' . $param)) ?>: <?= e(number_format($rating['by_param'][$param], 1, '.', '')) ?></p>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
