<?php
declare(strict_types=1);

// Настройки проекта. Для XAMPP пароль root обычно пустой.
return [
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3307,          // если меняли порт в XAMPP, укажите новый (например 3307)
        'name'    => 'hostel',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    'base_url'         => '/hostel/public',
    'upload_dir'       => __DIR__ . '/../uploads',
    'private_dir'      => __DIR__ . '/../private_uploads',   // документы владельцев, не доступны по ссылке
    'max_upload_bytes' => 5 * 1024 * 1024,   // 5 МБ
    'allowed_langs'    => ['ru', 'en', 'tr'],
    'lang_names'       => ['ru' => 'Русский', 'en' => 'English', 'tr' => 'Türkçe'],
    'default_lang'     => 'ru',
    'session_name'     => 'hostel_session',
];
