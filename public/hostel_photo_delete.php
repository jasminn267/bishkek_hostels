<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/hostels.php';
start_session();

$owner = require_role('owner');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('hostels.php');
}
csrf_check();

$hostelId = (int) ($_POST['hostel_id'] ?? 0);
$photoId = (int) ($_POST['photo_id'] ?? 0);

if (delete_hostel_photo((int) $owner['id'], $hostelId, $photoId)) {
    flash('ok', t('photo_deleted'));
} else {
    flash('error', t('error_not_found'));
}
redirect('hostel_edit.php?id=' . $hostelId);
