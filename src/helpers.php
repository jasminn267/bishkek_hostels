<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

$GLOBALS['APP_CONFIG'] = require __DIR__ . '/../config/config.php';

/** Запуск сессии с защитой cookie. */
function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name($GLOBALS['APP_CONFIG']['session_name']);
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    // Автовыход: после 2 часов без действий вход сбрасывается
    $idleLimit = 2 * 3600;
    if (isset($_SESSION['last_activity']) && time() - (int) $_SESSION['last_activity'] > $idleLimit) {
        $_SESSION = [];
        $_SESSION['flash'] = [['type' => 'warn', 'message' => t('session_expired')]];
    }
    $_SESSION['last_activity'] = time();
}

/** Экранирование вывода. Использовать для любого текста из базы или формы. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Ссылка внутри проекта с учётом базового адреса. */
function url(string $path = ''): string
{
    return rtrim($GLOBALS['APP_CONFIG']['base_url'], '/') . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Проверка токена в POST. Без неё любое действие отклоняется. */
function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(403);
        exit(t('error_csrf'));
    }
}

/* ---------- Сообщения ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

/* ---------- Языки ---------- */

function current_lang(): string
{
    $langs = $GLOBALS['APP_CONFIG']['allowed_langs'];
    $lang = $_SESSION['lang'] ?? $GLOBALS['APP_CONFIG']['default_lang'];
    return in_array($lang, $langs, true) ? $lang : $GLOBALS['APP_CONFIG']['default_lang'];
}

/** Перевод строки по ключу. Если ключа нет, возвращается сам ключ. */
function t(string $key): string
{
    static $cache = [];
    $lang = current_lang();
    if (!isset($cache[$lang])) {
        $cache[$lang] = require __DIR__ . '/../lang/' . $lang . '.php';
    }
    return $cache[$lang][$key] ?? $key;
}
