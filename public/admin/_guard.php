<?php
declare(strict_types=1);

/*
 * Проверка администратора. Подключается в начале каждой страницы админки.
 * Скрытая ссылка не защищает: доступ проверяется здесь, на сервере.
 */
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/owners.php';
start_session();

function admin_guard(): array
{
    $admin = current_account('admin');
    if ($admin === null) {
        flash('error', t('error_admin_only'));
        redirect('admin/login.php');
    }
    return $admin;
}
