<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/reviews.php';
start_session();

$owner = require_role('owner');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('hostels.php');
}
csrf_check();

$hostelId = (int) ($_POST['hostel_id'] ?? 0);
$action = (string) ($_POST['action'] ?? '');

if ($action === 'checkin') {
    $error = owner_stay_checkin((int) $owner['id'], (int) ($_POST['booking_id'] ?? 0));
    flash($error === null ? 'ok' : 'error', t($error ?? 'stay_checked_in_ok'));
} elseif ($action === 'checkout') {
    $error = owner_stay_checkout((int) $owner['id'], (int) ($_POST['stay_id'] ?? 0));
    flash($error === null ? 'ok' : 'error', t($error ?? 'stay_checked_out_ok'));
} else {
    flash('error', t('error_not_found'));
}

redirect('owner_bookings.php?hostel_id=' . $hostelId);
