<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/complaints.php';
start_session();

require_role('user');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('search.php');
}
csrf_check();

$guest    = current_account('user');
$hostelId = (int) ($_POST['hostel_id'] ?? 0);
$photoId  = (int) ($_POST['photo_id'] ?? 0);
$reason   = (string) ($_POST['reason'] ?? '');

$error = create_photo_report((int) $guest['id'], $photoId, $reason);
if ($error === null) {
    flash('ok', t('photo_report_sent'));
} else {
    flash('error', t($error));
}
redirect('hostel.php?id=' . $hostelId);
