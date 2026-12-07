<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
start_session();

// Выход только через POST с токеном, чтобы его нельзя было вызвать ссылкой со стороннего сайта
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
csrf_check();

logout();
start_session();
flash('ok', t('logout_ok'));
redirect('index.php');
