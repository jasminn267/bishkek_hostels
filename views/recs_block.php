<?php
/** Блок «Рекомендуем». Перед подключением нужна переменная $recs из recommended_hostels(). */
?>
<?php if ($recs !== []): ?>
<div class="card">
    <h2><?= e(t('rec_title')) ?></h2>
    <?php foreach ($recs as $h): ?>
        <div style="border-top:1px solid #ddd;padding:12px 0">
            <p>
                <strong><?= e($h['name']) ?></strong>
                <?php if ($h['overall'] !== null): ?>
                    · <?= e(number_format((float) $h['overall'], 1, '.', '')) ?> / 10
                <?php endif; ?>
            </p>
            <p class="hint">
                <?= e($h['address']) ?>
                <?php if ($h['min_price'] !== null): ?>
                    · <?= e(t('search_from_price')) ?> <?= e(number_format((float) $h['min_price'], 0, '.', ' ')) ?> <?= e(t('som')) ?>
                <?php endif; ?>
            </p>
            <p class="hint"><?= e(t($h['reason'])) ?></p>
            <a class="btn secondary" href="<?= e(url('hostel.php?id=' . (int) $h['id'])) ?>"><?= e(t('search_show')) ?></a>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
