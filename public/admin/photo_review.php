<?php
declare(strict_types=1);

require __DIR__ . '/_guard.php';
require_once __DIR__ . '/../../src/complaints.php';

admin_guard();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/photo_reports.php');
}
csrf_check();

$reportId = (int) ($_POST['report_id'] ?? 0);
$decision = (string) ($_POST['decision'] ?? '');
$comment  = mb_substr(trim((string) ($_POST['comment'] ?? '')), 0, 500);

if ($reportId > 0 && resolve_photo_report($reportId, $decision, $comment)) {
    flash('ok', t('admin_decided'));
} else {
    flash('error', t('error_generic'));
}
redirect('admin/photo_reports.php');
