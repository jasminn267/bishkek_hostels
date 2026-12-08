<?php
declare(strict_types=1);

/**
 * Общие настройки проекта.
 *
 * Сервер у каждого свой: в XAMPP порт MySQL обычно 3306 (иногда 3307)
 * и пустой пароль, в MAMP на macOS — порт 8889 и пароль root.
 * Чтобы не править этот файл при каждом обмене кодом, создайте рядом
 * свой config.local.php — он перекроет нужные значения и не попадёт в Git.
 * Образец лежит в config.local.php.example.
 */
$config = [
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3307,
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

$localFile = __DIR__ . '/config.local.php';
if (is_file($localFile)) {
    $local = require $localFile;
    if (is_array($local)) {
        if (isset($local['db']) && is_array($local['db'])) {
            $config['db'] = array_merge($config['db'], $local['db']);
            unset($local['db']);
        }
        $config = array_merge($config, $local);
    }
}

return $config;
