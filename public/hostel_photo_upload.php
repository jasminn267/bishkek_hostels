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
$error = add_hostel_photo((int) $owner['id'], $hostelId, $_FILES['photo'] ?? []);

if ($error !== null) {
    flash('error', t($error));
} else {
    flash('ok', t('photo_added'));
}
redirect('hostel_edit.php?id=' . $hostelId);
