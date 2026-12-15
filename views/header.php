<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/notifications.php';

/** Общая шапка. Перед подключением должны быть вызваны start_session() и auth.php. */
$owner = current_account('owner');
$guest = current_account('user');
$admin = current_account('admin');
$here = basename($_SERVER['SCRIPT_NAME']);

/** Пометка текущей страницы: нужна для подсветки и для скринридера. */
function nav_current(string $file, string $here): string
{
    return $file === $here ? ' aria-current="page"' : '';
}
?>
<!doctype html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($pageTitle ?? '') !== '' ? $pageTitle . ' — ' : '') . e(t('site_name')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700;800&display=swap">
    <link rel="stylesheet" href="<?= e(url('style.css')) ?>">
    <link rel="icon" href="<?= e(url('favicon.svg')) ?>" type="image/svg+xml">
</head>
<body>
<a class="skip-link" href="#main"><?= e(t('skip_to_content')) ?></a>
<header class="top">
    <a class="brand" href="<?= e(url('index.php')) ?>">
        <?php require __DIR__ . '/brand.php'; ?>
        <span><?= e(t('site_name')) ?></span>
    </a>
    <nav class="nav">
        <a href="<?= e(url('catalog.php')) ?>"<?= nav_current('catalog.php', $here) ?>><?= e(t('nav_catalog')) ?></a>
        <a href="<?= e(url('search.php')) ?>"<?= nav_current('search.php', $here) ?>><?= e(t('nav_search')) ?></a>
        <?php if ($owner): ?>
            <a href="<?= e(url('dashboard.php')) ?>"<?= nav_current('dashboard.php', $here) ?>><?= e(t('nav_dashboard')) ?></a>
            <a href="<?= e(url('hostels.php')) ?>"<?= nav_current('hostels.php', $here) ?>><?= e(t('nav_hostels')) ?></a>
            <?php $unread = unread_count('owner', (int) $owner['id']); ?>
            <a class="nav-bell" href="<?= e(url('notifications.php')) ?>"<?= nav_current('notifications.php', $here) ?>>
                <?= e(t('nav_notifications')) ?><?php if ($unread > 0): ?><span class="badge"><?= (int) $unread ?></span><?php endif; ?>
            </a>
            <a href="<?= e(url('profile.php')) ?>"<?= nav_current('profile.php', $here) ?>><?= e(t('nav_profile')) ?></a>
            <form method="post" action="<?= e(url('logout.php')) ?>" class="inline">
                <?= csrf_field() ?>
                <button type="submit" class="link"><?= e(t('nav_logout')) ?></button>
            </form>
        <?php elseif ($admin): ?>
            <a href="<?= e(url('admin/index.php')) ?>"><?= e(t('nav_admin')) ?></a>
            <form method="post" action="<?= e(url('logout.php')) ?>" class="inline">
                <?= csrf_field() ?>
                <button type="submit" class="link"><?= e(t('nav_logout')) ?></button>
            </form>
        <?php elseif ($guest): ?>
            <a href="<?= e(url('bookings.php')) ?>"<?= nav_current('bookings.php', $here) ?>><?= e(t('nav_bookings')) ?></a>
            <a href="<?= e(url('favorites.php')) ?>"<?= nav_current('favorites.php', $here) ?>><?= e(t('nav_favorites')) ?></a>
            <?php $unread = unread_count('user', (int) $guest['id']); ?>
            <a class="nav-bell" href="<?= e(url('notifications.php')) ?>"<?= nav_current('notifications.php', $here) ?>>
                <?= e(t('nav_notifications')) ?><?php if ($unread > 0): ?><span class="badge"><?= (int) $unread ?></span><?php endif; ?>
            </a>
            <a href="<?= e(url('account.php')) ?>"<?= nav_current('account.php', $here) ?>><?= e(t('nav_account')) ?></a>
            <form method="post" action="<?= e(url('logout.php')) ?>" class="inline">
                <?= csrf_field() ?>
                <button type="submit" class="link"><?= e(t('nav_logout')) ?></button>
            </form>
        <?php else: ?>
            <a href="<?= e(url('login.php')) ?>"><?= e(t('nav_login')) ?></a>
            <a href="<?= e(url('register.php')) ?>"><?= e(t('nav_register')) ?></a>
        <?php endif; ?>
        <form method="get" action="<?= e(url('lang.php')) ?>" class="inline">
            <select name="set" class="lang-select" aria-label="Language" onchange="this.form.submit()">
                <?php foreach ($GLOBALS['APP_CONFIG']['allowed_langs'] as $code): ?>
                    <option value="<?= e($code) ?>"<?= current_lang() === $code ? ' selected' : '' ?>><?= e($GLOBALS['APP_CONFIG']['lang_names'][$code]) ?></option>
                <?php endforeach; ?>
            </select>
            <noscript><button type="submit" class="link">OK</button></noscript>
        </form>
    </nav>
</header>
<main class="container" id="main">
    <?php foreach (take_flashes() as $f): ?>
        <div class="flash <?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
