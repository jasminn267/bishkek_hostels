<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/auth.php';
start_session();

// Ссылки на эту страницу нет ни в шапке, ни на главной
$error = null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    $account = check_login('admin', $email, $password);
    if ($account === null) {
        $error = t('error_login_wrong');
    } else {
        login_as('admin', (int) $account['id']);
        redirect('admin/index.php');
    }
}

$pageTitle = t('admin_login_title');
require __DIR__ . '/../../views/header.php';
?>
<div class="card narrow">
    <h1><?= e(t('admin_login_title')) ?></h1>

    <?php if ($error): ?>
        <div class="errors"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('admin/login.php')) ?>">
        <?= csrf_field() ?>

        <label for="email"><?= e(t('email')) ?></label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required>

        <label for="password"><?= e(t('password')) ?></label>
        <input type="password" id="password" name="password" required>

        <button class="btn" type="submit"><?= e(t('submit_login')) ?></button>
    </form>
</div>
<?php require __DIR__ . '/../../views/footer.php'; ?>
