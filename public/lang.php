<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/helpers.php';
start_session();

// Переключение языка сохраняется в сессии
$lang = (string) ($_GET['set'] ?? '');
if (in_array($lang, $GLOBALS['APP_CONFIG']['allowed_langs'], true)) {
    $_SESSION['lang'] = $lang;
}
redirect('index.php');
