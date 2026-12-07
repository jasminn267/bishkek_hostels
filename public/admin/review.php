<?php
declare(strict_types=1);

require __DIR__ . '/_guard.php';

admin_guard();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/index.php');
}
csrf_check();

$id = (int) ($_POST['id'] ?? 0);
$decision = (string) ($_POST['decision'] ?? '');
$comment = mb_substr(trim((string) ($_POST['comment'] ?? '')), 0, 500);

if ($id > 0 && review_verification($id, $decision, $comment)) {
    flash('ok', t('admin_decided'));
} else {
    flash('error', t('error_generic'));
}
redirect('admin/index.php');
