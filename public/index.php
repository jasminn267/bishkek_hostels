<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/recommendations.php';
start_session();

$owner = current_account('owner');
$guest = current_account('user');
$recs  = recommended_hostels($guest ? (int) $guest['id'] : null);

$pageTitle = '';
require __DIR__ . '/../views/header.php';
?>
<div class="card">
    <h1><?= e(t('site_name')) ?></h1>
    <p class="hint"><?= e(t('welcome_owner')) ?></p>

    <?php if ($owner): ?>
        <a class="btn" href="<?= e(url('dashboard.php')) ?>"><?= e(t('nav_dashboard')) ?></a>
    <?php elseif ($guest): ?>
        <a class="btn" href="<?= e(url('account.php')) ?>"><?= e(t('nav_account')) ?></a>
    <?php else: ?>
        <div class="grid2">
            <div>
                <a class="btn" href="<?= e(url('register.php?type=owner')) ?>"><?= e(t('register_owner')) ?></a>
            </div>
            <div>
                <a class="btn secondary" href="<?= e(url('register.php?type=user')) ?>"><?= e(t('register_user')) ?></a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../views/recs_block.php'; ?>
<?php require __DIR__ . '/../views/footer.php'; ?>
