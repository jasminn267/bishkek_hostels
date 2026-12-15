<?php
declare(strict_types=1);

require __DIR__ . '/_guard.php';
require_once __DIR__ . '/../../src/admin_stats.php';

$admin = admin_guard();

$from = (string) ($_GET['from'] ?? date('Y-m-d', strtotime('-30 days')));
$to   = (string) ($_GET['to'] ?? date('Y-m-d'));
$bad  = strtotime($from) === false || strtotime($to) === false || $from > $to;
if ($bad) {
    $from = date('Y-m-d', strtotime('-30 days'));
    $to   = date('Y-m-d');
}

$totals = admin_totals();
$money  = admin_money($from, $to);
$owners = admin_owner_rows($from, $to);
$top    = admin_top_hostels($from, $to);

$money_fmt = fn(float $v): string => number_format($v, 0, '.', ' ');

$pageTitle = t('stats_title');
require __DIR__ . '/../../views/header.php';
?>
<h1><?= e(t('stats_title')) ?></h1>
<p><a class="btn secondary" href="<?= e(url('admin/index.php')) ?>"><?= e(t('admin_title')) ?></a>
   <a class="btn secondary" href="<?= e(url('admin/photo_reports.php')) ?>"><?= e(t('admin_reports_link')) ?></a></p>

<?php if ($bad): ?>
    <p class="flash err"><?= e(t('report_bad_period')) ?></p>
<?php endif; ?>

<section class="card">
    <form method="get" class="inline period-form">
        <label for="from"><?= e(t('report_from')) ?></label>
        <input type="date" id="from" name="from" value="<?= e($from) ?>" required>
        <label for="to"><?= e(t('report_to')) ?></label>
        <input type="date" id="to" name="to" value="<?= e($to) ?>" required>
        <button class="btn" type="submit"><?= e(t('report_show')) ?></button>
    </form>
</section>

<section class="card">
    <h2><?= e(t('stats_money')) ?></h2>
    <div class="kpis">
        <div class="kpi">
            <strong><?= e($money_fmt($money['fee'])) ?> <?= e(t('som')) ?></strong>
            <span><?= e(t('stats_fee')) ?> (<?= (int) $money['percent'] ?>%)</span>
        </div>
        <div class="kpi">
            <strong><?= e($money_fmt($money['turnover'])) ?> <?= e(t('som')) ?></strong>
            <span><?= e(t('stats_turnover')) ?></span>
        </div>
        <div class="kpi">
            <strong><?= e($money_fmt($money['online'])) ?> <?= e(t('som')) ?></strong>
            <span><?= e(t('stats_online')) ?></span>
        </div>
        <div class="kpi">
            <strong><?= e($money_fmt($money['onsite'])) ?> <?= e(t('som')) ?></strong>
            <span><?= e(t('stats_onsite')) ?></span>
        </div>
        <div class="kpi">
            <strong><?= (int) $money['bookings'] ?></strong>
            <span><?= e(t('stats_bookings_period')) ?></span>
        </div>
    </div>
    <p class="hint"><?= e(t('stats_fee_note')) ?></p>
</section>

<section class="card">
    <h2><?= e(t('stats_platform')) ?></h2>
    <div class="kpis">
        <div class="kpi">
            <strong><?= (int) $totals['owners'] ?></strong>
            <span><?= e(t('stats_owners')) ?></span>
        </div>
        <div class="kpi">
            <strong><?= (int) $totals['owners_verified'] ?></strong>
            <span><?= e(t('stats_verified')) ?></span>
        </div>
        <div class="kpi<?= $totals['owners_pending'] > 0 ? ' warn' : '' ?>">
            <strong><?= (int) $totals['owners_pending'] ?></strong>
            <span><?= e(t('stats_pending')) ?></span>
        </div>
        <div class="kpi">
            <strong><?= (int) $totals['hostels'] ?></strong>
            <span><?= e(t('stats_hostels')) ?></span>
        </div>
        <div class="kpi">
            <strong><?= (int) $totals['users'] ?></strong>
            <span><?= e(t('stats_guests')) ?></span>
        </div>
        <div class="kpi">
            <strong><?= (int) $totals['living'] ?></strong>
            <span><?= e(t('stats_living')) ?></span>
        </div>
        <div class="kpi<?= $totals['open_reports'] > 0 ? ' warn' : '' ?>">
            <strong><?= (int) $totals['open_reports'] ?></strong>
            <span><?= e(t('stats_open_reports')) ?></span>
        </div>
    </div>
</section>

<section class="card">
    <h2><?= e(t('stats_owners_table')) ?></h2>
    <table class="table">
        <tr>
            <th><?= e(t('stats_owner')) ?></th>
            <th><?= e(t('stats_status')) ?></th>
            <th><?= e(t('stats_hostels')) ?></th>
            <th><?= e(t('stats_bookings_period')) ?></th>
            <th><?= e(t('stats_revenue')) ?></th>
            <th><?= e(t('stats_fee_short')) ?></th>
            <th><?= e(t('rating_title')) ?></th>
        </tr>
        <?php foreach ($owners as $row): ?>
            <tr>
                <td>
                    <strong><?= e($row['full_name']) ?></strong><br>
                    <span class="hint"><?= e($row['email']) ?><?= $row['phone'] ? ' · ' . e($row['phone']) : '' ?></span>
                </td>
                <td>
                    <span class="pill <?= $row['status'] === 'verified' ? 'free' : 'full' ?>">
                        <?= e(t('status_' . $row['status'])) ?>
                    </span>
                </td>
                <td><?= (int) $row['hostels'] ?></td>
                <td><?= (int) $row['bookings'] ?></td>
                <td><?= e($money_fmt((float) $row['revenue'])) ?></td>
                <td><strong><?= e($money_fmt((float) $row['fee'])) ?></strong></td>
                <td><?= $row['rating'] !== null ? e(number_format((float) $row['rating'], 1, '.', '')) : '&mdash;' ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</section>

<section class="card">
    <h2><?= e(t('stats_top')) ?></h2>
    <table class="table">
        <tr>
            <th><?= e(t('hostel')) ?></th>
            <th><?= e(t('stats_owner')) ?></th>
            <th><?= e(t('stats_bookings_period')) ?></th>
            <th><?= e(t('stats_revenue')) ?></th>
        </tr>
        <?php foreach ($top as $row): ?>
            <tr>
                <td><?= e($row['name']) ?></td>
                <td class="hint"><?= e($row['owner_name']) ?></td>
                <td><?= (int) $row['bookings'] ?></td>
                <td><?= e($money_fmt((float) $row['revenue'])) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</section>

<?php require __DIR__ . '/../../views/footer.php'; ?>
