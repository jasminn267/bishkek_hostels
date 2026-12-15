<?php
declare(strict_types=1);

require __DIR__ . '/_guard.php';

$admin = admin_guard();
$queue = pending_verifications();

$pageTitle = t('admin_title');
require __DIR__ . '/../../views/header.php';
?>
<h1><?= e(t('admin_title')) ?></h1>
<p><a class="btn" href="<?= e(url('admin/stats.php')) ?>"><?= e(t('stats_title')) ?></a>
   <a class="btn secondary" href="<?= e(url('admin/photo_reports.php')) ?>"><?= e(t('admin_reports_link')) ?></a></p>

<?php if ($queue === []): ?>
    <div class="card"><p><?= e(t('admin_queue_empty')) ?></p></div>
<?php endif; ?>

<?php foreach ($queue as $item): ?>
    <div class="card">
        <h2><?= e($item['full_name']) ?></h2>
        <p class="hint">
            <?= e(t('admin_owner')) ?>: <?= e($item['email']) ?>, <?= e($item['phone']) ?><br>
            <?= e(t('admin_submitted')) ?>: <?= e($item['created_at']) ?>
        </p>
        <p>
            <a href="<?= e(url('admin/document.php?id=' . (int) $item['id'])) ?>" target="_blank" rel="noopener">
                <?= e(t('admin_view_doc')) ?>
            </a>
        </p>

        <form method="post" action="<?= e(url('admin/review.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">

            <label for="comment-<?= (int) $item['id'] ?>"><?= e(t('admin_comment_label')) ?></label>
            <textarea id="comment-<?= (int) $item['id'] ?>" name="comment" rows="2"
                      style="width:100%;padding:10px;border:1px solid #bbb;border-radius:6px;font:inherit"></textarea>

            <button class="btn" type="submit" name="decision" value="verified"><?= e(t('admin_approve')) ?></button>
            <button class="btn secondary" type="submit" name="decision" value="rejected"><?= e(t('admin_reject')) ?></button>
        </form>
    </div>
<?php endforeach; ?>
<?php require __DIR__ . '/../../views/footer.php'; ?>
