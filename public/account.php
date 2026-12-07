<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/recommendations.php';
start_session();

$guest = require_role('user');
$recs  = recommended_hostels((int) $guest['id']);

$pageTitle = t('account_title');
require __DIR__ . '/../views/header.php';
?>
<h1><?= e(t('account_title')) ?></h1>
<div class="card">
    <p><strong><?= e($guest['full_name']) ?></strong><br><span class="hint"><?= e($guest['email']) ?></span></p>
    <p><?= e(t('welcome_user')) ?></p>
</div>
<?php require __DIR__ . '/../views/recs_block.php'; ?>
<?php require __DIR__ . '/../views/footer.php'; ?>
