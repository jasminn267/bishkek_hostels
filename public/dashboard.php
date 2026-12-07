<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/owners.php';
start_session();

$owner = require_role('owner');

$statusKeys = [
    'pending'  => 'status_pending',
    'verified' => 'status_verified',
    'rejected' => 'status_rejected',
];

$stmt = db()->prepare('SELECT COUNT(*) AS c FROM hostels WHERE owner_id = ?');
$stmt->execute([$owner['id']]);
$hostelsCount = (int) $stmt->fetch()['c'];

$latest = latest_verification((int) $owner['id']);
$isPending = pending_verification((int) $owner['id']) !== null;

$pageTitle = t('dashboard_title');
require __DIR__ . '/../views/header.php';
?>
<h1><?= e(t('dashboard_title')) ?></h1>

<?php if ($owner['status'] !== 'verified'): ?>
    <div class="flash warn"><?= e(t('owner_pending_note')) ?></div>
<?php endif; ?>

<div class="grid2">
    <div class="card">
        <h2><?= e(t('status_label')) ?></h2>
        <span class="badge <?= e($owner['status']) ?>"><?= e(t($statusKeys[$owner['status']])) ?></span>
    </div>
    <div class="card">
        <h2><?= e(t('hostels_count')) ?></h2>
        <p style="font-size:32px;font-weight:700;margin:0"><?= $hostelsCount ?></p>
    </div>
</div>

<?php if ($latest && $latest['status'] === 'rejected' && $latest['admin_comment']): ?>
    <div class="card">
        <h2><?= e(t('last_review')) ?></h2>
        <p><?= nl2br(e($latest['admin_comment'])) ?></p>
    </div>
<?php endif; ?>

<?php if ($owner['status'] !== 'verified' && !$isPending): ?>
    <div class="card">
        <h2><?= e(t('upload_title')) ?></h2>
        <p class="hint"><?= e(t('upload_hint')) ?></p>
        <form method="post" action="<?= e(url('verify_upload.php')) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <label for="document"><?= e(t('upload_label')) ?></label>
            <input type="file" id="document" name="document" accept=".pdf,.jpg,.jpeg,.png" required>
            <button class="btn" type="submit"><?= e(t('upload_submit')) ?></button>
        </form>
    </div>
<?php endif; ?>

<div class="card">
    <p><?= e(t('welcome_owner')) ?></p>
</div>
<?php require __DIR__ . '/../views/footer.php'; ?>
