<?php
declare(strict_types=1);

require __DIR__ . '/_guard.php';
require_once __DIR__ . '/../../src/complaints.php';

$admin = admin_guard();
$reports = admin_open_photo_reports();

$pageTitle = t('admin_reports_title');
require __DIR__ . '/../../views/header.php';
?>
<h1><?= e(t('admin_reports_title')) ?></h1>
<p><a href="<?= e(url('admin/index.php')) ?>">&larr; <?= e(t('admin_title')) ?></a></p>

<?php if ($reports === []): ?>
    <div class="card"><p><?= e(t('admin_reports_empty')) ?></p></div>
<?php endif; ?>

<?php foreach ($reports as $r): ?>
    <div class="card">
        <h2><?= e($r['hostel_name']) ?></h2>
        <p class="hint">
            <?= e(t('admin_report_by')) ?>: <?= e($r['reporter_name']) ?> · <?= e($r['created_at']) ?>
        </p>
        <img src="<?= e(photo_url($r['file_path'])) ?>" alt=""
             style="width:100%;max-width:360px;height:auto;border-radius:6px">
        <p><?= nl2br(e($r['reason'])) ?></p>

        <form method="post" action="<?= e(url('admin/photo_review.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="report_id" value="<?= (int) $r['id'] ?>">

            <label for="comment-<?= (int) $r['id'] ?>"><?= e(t('admin_comment_label')) ?></label>
            <textarea id="comment-<?= (int) $r['id'] ?>" name="comment" rows="2"
                      style="width:100%;padding:10px;border:1px solid #bbb;border-radius:6px;font:inherit"></textarea>

            <button class="btn" type="submit" name="decision" value="remove"><?= e(t('admin_report_remove')) ?></button>
            <button class="btn secondary" type="submit" name="decision" value="dismiss"><?= e(t('admin_report_dismiss')) ?></button>
        </form>
    </div>
<?php endforeach; ?>
<?php require __DIR__ . '/../../views/footer.php'; ?>
