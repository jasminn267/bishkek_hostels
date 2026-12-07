<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/bookings.php';
start_session();

$guest = require_role('user');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('bookings.php');
}
csrf_check();

[$error, $fee] = cancel_booking((int) $guest['id'], (int) ($_POST['booking_id'] ?? 0));

if ($error !== null) {
    flash('error', t($error));
} else {
    flash('ok', t('booking_cancelled'));
    if ($fee > 0) {
        flash('warn', t('booking_fee_note') . ' ' . number_format($fee, 0, '.', ' ') . ' ' . t('som'));
    }
}
redirect('bookings.php');
