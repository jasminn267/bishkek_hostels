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
<section class="hero">
    <h1><?= e(t('hero_title')) ?></h1>
    <p><?= e(t('hero_sub')) ?></p>

    <form class="hero-search" method="get" action="<?= e(url('search.php')) ?>">
        <div>
            <label for="hero_in"><?= e(t('search_check_in')) ?></label>
            <input type="date" id="hero_in" name="check_in" value="<?= e(date('Y-m-d')) ?>" required>
        </div>
        <div>
            <label for="hero_out"><?= e(t('search_check_out')) ?></label>
            <input type="date" id="hero_out" name="check_out" value="<?= e(date('Y-m-d', strtotime('+3 days'))) ?>" required>
        </div>
        <button class="btn" type="submit"><?= e(t('hero_search_btn')) ?></button>
    </form>

    <ul class="trust">
        <li><?= e(t('trust_verified')) ?></li>
        <li><?= e(t('trust_reviews')) ?></li>
        <li><?= e(t('trust_photos')) ?></li>
    </ul>
</section>

<?php if ($owner): ?>
    <p><a class="btn" href="<?= e(url('dashboard.php')) ?>"><?= e(t('nav_dashboard')) ?></a></p>
<?php elseif ($guest): ?>
    <p><a class="btn secondary" href="<?= e(url('account.php')) ?>"><?= e(t('nav_account')) ?></a></p>
<?php else: ?>
    <section class="card">
        <h2><?= e(t('home_owner_title')) ?></h2>
        <p class="hint"><?= e(t('home_owner_text')) ?></p>
        <a class="btn" href="<?= e(url('register.php?type=owner')) ?>"><?= e(t('register_owner')) ?></a>
        <a class="btn secondary" href="<?= e(url('register.php?type=user')) ?>"><?= e(t('register_user')) ?></a>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/../views/recs_block.php'; ?>
<?php require __DIR__ . '/../views/footer.php'; ?>
