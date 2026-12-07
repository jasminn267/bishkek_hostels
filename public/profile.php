<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
start_session();

$owner = require_role('owner');
$errors = [];
$values = [
    'full_name' => $owner['full_name'],
    'phone'     => $owner['phone'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $values['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
    $values['phone']     = trim((string) ($_POST['phone'] ?? ''));
    $password            = (string) ($_POST['password'] ?? '');

    if ($values['full_name'] === '') {
        $errors[] = t('error_name_required');
    }
    if ($values['phone'] === '') {
        $errors[] = t('error_phone_required');
    }
    if ($password !== '' && mb_strlen($password) < 8) {
        $errors[] = t('error_password_short');
    }

    if ($errors === []) {
        $stmt = db()->prepare('UPDATE owners SET full_name = ?, phone = ? WHERE id = ?');
        $stmt->execute([$values['full_name'], $values['phone'], $owner['id']]);

        if ($password !== '') {
            $stmt = db()->prepare('UPDATE owners SET password_hash = ? WHERE id = ?');
            $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $owner['id']]);
        }

        flash('ok', t('profile_saved'));
        redirect('profile.php');
    }
}

$pageTitle = t('profile_title');
require __DIR__ . '/../views/header.php';
?>
<div class="card narrow" style="max-width:600px">
    <h1><?= e(t('profile_title')) ?></h1>

    <?php if ($errors): ?>
        <div class="errors"><ul>
            <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('profile.php')) ?>">
        <?= csrf_field() ?>

        <label><?= e(t('email')) ?></label>
        <input type="email" value="<?= e($owner['email']) ?>" disabled>

        <label for="full_name"><?= e(t('full_name')) ?></label>
        <input type="text" id="full_name" name="full_name" value="<?= e($values['full_name']) ?>" required>

        <label for="phone"><?= e(t('phone')) ?> *</label>
        <input type="tel" id="phone" name="phone" value="<?= e($values['phone']) ?>" required>

        <label for="password"><?= e(t('change_password')) ?></label>
        <input type="password" id="password" name="password" minlength="8">

        <button class="btn" type="submit"><?= e(t('save')) ?></button>
    </form>
</div>
<?php require __DIR__ . '/../views/footer.php'; ?>
