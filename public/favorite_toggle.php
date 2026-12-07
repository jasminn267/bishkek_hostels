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
$result = toggle_favorite((int) $guest['id'], $hostelId);

if ($result === null) {
    flash('error', t('error_not_found'));
    redirect('search.php');
}
flash('ok', t($result ? 'fav_added' : 'fav_removed'));
redirect('hostel.php?id=' . $hostelId);
