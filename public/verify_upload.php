<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/owners.php';
start_session();

$owner = require_role('owner');

// Загрузка только через POST с токеном
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}
csrf_check();

if ($owner['status'] === 'verified') {
    flash('ok', t('upload_already_verified'));
    redirect('dashboard.php');
}
if (pending_verification((int) $owner['id']) !== null) {
    flash('warn', t('upload_already_pending'));
    redirect('dashboard.php');
}

$error = store_owner_document((int) $owner['id'], $_FILES['document'] ?? []);
if ($error !== null) {
    flash('error', t($error));
} else {
    flash('ok', t('upload_ok'));
}
redirect('dashboard.php');
