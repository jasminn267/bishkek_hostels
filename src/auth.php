<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

/*
 * Три типа аккаунтов: admin, owner, user (гость).
 * В сессии хранится только тип и id, данные читаются из базы.
 */

function login_as(string $role, int $id): void
{
    session_regenerate_id(true);
    $_SESSION['role'] = $role;
    $_SESSION['account_id'] = $id;
    unset($_SESSION['csrf']);
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Текущий вошедший аккаунт нужного типа или null. */
function current_account(string $role): ?array
{
    if (($_SESSION['role'] ?? null) !== $role || empty($_SESSION['account_id'])) {
        return null;
    }
    $tables = ['admin' => 'admins', 'owner' => 'owners', 'user' => 'users'];
    $stmt = db()->prepare("SELECT * FROM {$tables[$role]} WHERE id = ?");
    $stmt->execute([$_SESSION['account_id']]);
    return $stmt->fetch() ?: null;
}

/** Требует вход нужного типа, иначе перенаправляет на страницу входа. */
function require_role(string $role): array
{
    $account = current_account($role);
    if ($account === null) {
        flash('error', t('error_login_required'));
        redirect('login.php');
    }
    return $account;
}

/** Регистрация владельца. Возвращает id или null, если email занят. */
function register_owner(string $email, string $password, string $name, string $phone): ?int
{
    $stmt = db()->prepare('SELECT id FROM owners WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        return null;
    }
    $stmt = db()->prepare(
        'INSERT INTO owners (email, password_hash, full_name, phone) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$email, password_hash($password, PASSWORD_DEFAULT), $name, $phone]);
    return (int) db()->lastInsertId();
}

/** Регистрация гостя. Возвращает id или null, если email занят. */
function register_user(string $email, string $password, string $name, ?string $phone): ?int
{
    $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        return null;
    }
    $stmt = db()->prepare(
        'INSERT INTO users (email, password_hash, full_name, phone) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$email, password_hash($password, PASSWORD_DEFAULT), $name, $phone]);
    return (int) db()->lastInsertId();
}

/** Проверка пароля для указанного типа аккаунта. */
function check_login(string $role, string $email, string $password): ?array
{
    $tables = ['admin' => 'admins', 'owner' => 'owners', 'user' => 'users'];
    $stmt = db()->prepare("SELECT * FROM {$tables[$role]} WHERE email = ?");
    $stmt->execute([$email]);
    $row = $stmt->fetch();
    if ($row && password_verify($password, $row['password_hash'])) {
        return $row;
    }
    return null;
}
