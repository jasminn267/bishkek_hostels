<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/bookings.php';
start_session();

$guest = require_role('user');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('search.php');
}
csrf_check();

$hostelId = (int) ($_POST['hostel_id'] ?? 0);
$roomId   = (int) ($_POST['room_id'] ?? 0);
$checkIn  = trim((string) ($_POST['check_in'] ?? ''));
$checkOut = trim((string) ($_POST['check_out'] ?? ''));
$method   = (string) ($_POST['payment_method'] ?? '');

[$bookingId, $error] = create_booking((int) $guest['id'], $hostelId, $roomId, $checkIn, $checkOut, $method);

if ($error !== null) {
    flash('error', t($error));
    redirect('hostel.php?id=' . $hostelId . '&check_in=' . urlencode($checkIn) . '&check_out=' . urlencode($checkOut));
}

flash('ok', t('booking_ok'));
if ($method === 'online') {
    flash('warn', t('pay_simulated_note'));
}
redirect('bookings.php');
