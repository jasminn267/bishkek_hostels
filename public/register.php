<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
start_session();

// Тип аккаунта: owner (владелец) или user (гость)
$role = (string) ($_POST['role'] ?? $_GET['type'] ?? 'user');
if (!in_array($role, ['owner', 'user'], true)) {
    $role = 'user';
}

$errors = [];
$values = ['full_name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $values['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
    $values['email']     = strtolower(trim((string) ($_POST['email'] ?? '')));
    $values['phone']     = trim((string) ($_POST['phone'] ?? ''));
    $password            = (string) ($_POST['password'] ?? '');
    $repeat              = (string) ($_POST['password_repeat'] ?? '');

    if ($values['full_name'] === '') {
        $errors[] = t('error_name_required');
    }
    if (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors[] = t('error_email_invalid');
    }
    if ($role === 'owner' && $values['phone'] === '') {
        $errors[] = t('error_phone_required');
    }
    if (mb_strlen($password) < 8) {
        $errors[] = t('error_password_short');
    }
    if ($password !== $repeat) {
        $errors[] = t('error_password_mismatch');
    }

    if ($errors === []) {
        $id = $role === 'owner'
            ? register_owner($values['email'], $password, $values['full_name'], $values['phone'])
            : register_user($values['email'], $password, $values['full_name'], $values['phone'] ?: null);

        if ($id === null) {
            $errors[] = t('error_email_taken');
        } else {
            login_as($role, $id);
            flash('ok', t('register_ok'));
            redirect($role === 'owner' ? 'dashboard.php' : 'account.php');
        }
    }
}

$pageTitle = $role === 'owner' ? t('register_owner') : t('register_user');
require __DIR__ . '/../views/header.php';
?>
<div class="card narrow">
    <h1><?= e($pageTitle) ?></h1>

    <?php if ($errors): ?>
        <div class="errors"><ul>
            <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('register.php?type=' . $role)) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="role" value="<?= e($role) ?>">

        <label for="full_name"><?= e(t('full_name')) ?></label>
        <input type="text" id="full_name" name="full_name" value="<?= e($values['full_name']) ?>" required>

        <label for="email"><?= e(t('email')) ?></label>
        <input type="email" id="email" name="email" value="<?= e($values['email']) ?>" required>

        <label for="phone"><?= e(t('phone')) ?><?= $role === 'user' ? '' : ' *' ?></label>
        <input type="tel" id="phone" name="phone" value="<?= e($values['phone']) ?>">

        <label for="password"><?= e(t('password')) ?></label>
        <input type="password" id="password" name="password" minlength="8" required>

        <label for="password_repeat"><?= e(t('password_repeat')) ?></label>
        <input type="password" id="password_repeat" name="password_repeat" minlength="8" required>

        <button class="btn" type="submit"><?= e(t('submit_register')) ?></button>
    </form>

    <p class="hint">
        <?= e(t('has_account')) ?> <a href="<?= e(url('login.php')) ?>"><?= e(t('nav_login')) ?></a>
    </p>
</div>
<?php require __DIR__ . '/../views/footer.php'; ?>
