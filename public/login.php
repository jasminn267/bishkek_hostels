<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
start_session();

$role = (string) ($_POST['role'] ?? 'owner');
if (!in_array($role, ['owner', 'user'], true)) {
    $role = 'owner';
}

$error = null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    $account = check_login($role, $email, $password);
    if ($account === null) {
        $error = t('error_login_wrong');
    } else {
        login_as($role, (int) $account['id']);
        flash('ok', t('login_ok'));
        redirect($role === 'owner' ? 'dashboard.php' : 'account.php');
    }
}

$pageTitle = t('login_title');
require __DIR__ . '/../views/header.php';
?>
<div class="card narrow">
    <h1><?= e(t('login_title')) ?></h1>

    <?php if ($error): ?>
        <div class="errors"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('login.php')) ?>">
        <?= csrf_field() ?>

        <label><?= e(t('login_role')) ?></label>
        <div class="radios">
            <label><input type="radio" name="role" value="owner" <?= $role === 'owner' ? 'checked' : '' ?>> <?= e(t('role_owner')) ?></label>
            <label><input type="radio" name="role" value="user" <?= $role === 'user' ? 'checked' : '' ?>> <?= e(t('role_user')) ?></label>
        </div>

        <label for="email"><?= e(t('email')) ?></label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required>

        <label for="password"><?= e(t('password')) ?></label>
        <input type="password" id="password" name="password" required>

        <button class="btn" type="submit"><?= e(t('submit_login')) ?></button>
    </form>

    <p class="hint">
        <?= e(t('no_account')) ?> <a href="<?= e(url('register.php')) ?>"><?= e(t('nav_register')) ?></a>
    </p>
</div>
<?php require __DIR__ . '/../views/footer.php'; ?>
