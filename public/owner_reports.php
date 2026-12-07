<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/reports.php';
start_session();

$owner = require_role('owner');
$hostelId = (int) ($_GET['hostel_id'] ?? 0);
$hostel = find_owned_hostel((int) $owner['id'], $hostelId);
if ($hostel === null) {
    flash('error', t('error_not_found'));
    redirect('hostels.php');
}

// По умолчанию — текущий месяц
$from = trim((string) ($_GET['from'] ?? date('Y-m-01')));
$to   = trim((string) ($_GET['to'] ?? date('Y-m-t')));

$report = owner_hostel_report((int) $owner['id'], $hostelId, $from, $to);

// Выгрузка в CSV выполняется до вывода страницы
if ($report !== null && ($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="report-' . $hostelId . '-' . $from . '-' . $to . '.csv"');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");            // чтобы Excel правильно открыл кириллицу
    fputcsv($out, [t('report_period'), $report['from'] . ' — ' . $report['to']]);
    fputcsv($out, [t('report_bookings'), $report['bookings']]);
    fputcsv($out, [t('report_confirmed'), $report['confirmed']]);
    fputcsv($out, [t('report_cancelled'), $report['cancelled']]);
    fputcsv($out, [t('report_revenue'), $report['revenue']]);
    fputcsv($out, [t('report_sold'), $report['sold']]);
    fputcsv($out, [t('report_capacity'), $report['capacity']]);
    fputcsv($out, [t('report_occupancy'), $report['occupancy'] . '%']);
    fputcsv($out, [t('report_check_ins'), $report['check_ins']]);
    fputcsv($out, [t('report_reviews'), $report['reviews']]);
    fputcsv($out, [t('report_avg_score'), $report['avg_score'] ?? '-']);
    fputcsv($out, []);
    fputcsv($out, [t('room_number'), t('room_type'), t('report_nights'), t('report_revenue')]);
    foreach ($report['per_room'] as $room) {
        fputcsv($out, [$room['number'], t('type_' . $room['type']), $room['nights'], $room['revenue']]);
    }
    fclose($out);
    exit;
}

$pageTitle = t('report_title');
require __DIR__ . '/../views/header.php';
?>
<p><a href="<?= e(url('hostel_edit.php?id=' . $hostelId)) ?>">&larr; <?= e($hostel['name']) ?></a></p>
<h1><?= e(t('report_title')) ?></h1>

<form method="get" action="<?= e(url('owner_reports.php')) ?>" class="card">
    <input type="hidden" name="hostel_id" value="<?= $hostelId ?>">
    <div class="grid2">
        <div>
            <label for="from"><?= e(t('report_from')) ?></label>
            <input type="date" id="from" name="from" value="<?= e($from) ?>" required>
        </div>
        <div>
            <label for="to"><?= e(t('report_to')) ?></label>
            <input type="date" id="to" name="to" value="<?= e($to) ?>" required>
        </div>
    </div>
    <button class="btn" type="submit"><?= e(t('report_show')) ?></button>
    <?php if ($report !== null): ?>
        <a class="btn secondary"
           href="<?= e(url('owner_reports.php?export=csv&hostel_id=' . $hostelId . '&from=' . urlencode($from) . '&to=' . urlencode($to))) ?>">
            <?= e(t('report_export')) ?>
        </a>
    <?php endif; ?>
</form>

<?php if ($report === null): ?>
    <div class="card"><p><?= e(t('error_dates')) ?></p></div>
    <?php require __DIR__ . '/../views/footer.php'; return; ?>
<?php endif; ?>

<div class="kpis">
    <div class="kpi">
        <span class="kpi-label"><?= e(t('report_bookings')) ?></span>
        <span class="kpi-value"><?= (int) $report['bookings'] ?></span>
        <span class="hint"><?= (int) $report['confirmed'] ?> <?= e(t('report_confirmed')) ?>,
            <?= (int) $report['cancelled'] ?> <?= e(t('report_cancelled')) ?></span>
    </div>
    <div class="kpi">
        <span class="kpi-label"><?= e(t('report_revenue')) ?></span>
        <span class="kpi-value"><?= e(number_format($report['revenue'], 0, '.', ' ')) ?></span>
        <span class="hint"><?= e(t('som')) ?> · <?= e(t('report_avg_booking')) ?>:
            <?= e(number_format($report['avg_booking'], 0, '.', ' ')) ?></span>
    </div>
    <div class="kpi">
        <span class="kpi-label"><?= e(t('report_occupancy')) ?></span>
        <span class="kpi-value"><?= e(number_format($report['occupancy'], 1, '.', '')) ?>%</span>
        <span class="hint"><?= (int) $report['sold'] ?> / <?= (int) $report['capacity'] ?>
            <?= e(t('report_nights')) ?></span>
    </div>
    <div class="kpi">
        <span class="kpi-label"><?= e(t('rating_title')) ?></span>
        <span class="kpi-value">
            <?= $report['rating']['overall'] === null ? '—' : e(number_format($report['rating']['overall'], 1, '.', '')) ?>
        </span>
        <span class="hint"><?= e(t('rating_count')) ?>: <?= (int) $report['rating']['reviews'] ?></span>
    </div>
</div>

<div class="card">
    <h2><?= e(t('report_details')) ?></h2>
    <table class="table">
        <tr><td><?= e(t('report_online')) ?></td>
            <td><?= e(number_format($report['online'], 0, '.', ' ')) ?> <?= e(t('som')) ?></td></tr>
        <tr><td><?= e(t('report_onsite')) ?></td>
            <td><?= e(number_format($report['onsite'], 0, '.', ' ')) ?> <?= e(t('som')) ?></td></tr>
        <tr><td><?= e(t('report_check_ins')) ?></td><td><?= (int) $report['check_ins'] ?></td></tr>
        <tr><td><?= e(t('report_living')) ?></td><td><?= (int) $report['living'] ?></td></tr>
        <tr><td><?= e(t('report_reviews')) ?></td><td><?= (int) $report['reviews'] ?></td></tr>
        <tr><td><?= e(t('report_avg_score')) ?></td>
            <td><?= $report['avg_score'] === null ? '—' : e(number_format($report['avg_score'], 1, '.', '')) ?></td></tr>
        <tr><td><?= e(t('report_open_reports')) ?></td><td><?= (int) $report['open_reports'] ?></td></tr>
    </table>
    <p class="hint"><?= e(t('report_note')) ?></p>
</div>

<div class="card">
    <h2><?= e(t('report_by_rooms')) ?></h2>
    <?php if ($report['per_room'] === []): ?>
        <p class="hint"><?= e(t('rooms_empty')) ?></p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th><?= e(t('room_number')) ?></th>
                    <th><?= e(t('room_type')) ?></th>
                    <th><?= e(t('report_nights')) ?></th>
                    <th><?= e(t('report_revenue')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($report['per_room'] as $room): ?>
                <tr>
                    <td><?= e($room['number']) ?></td>
                    <td><?= e(t('type_' . $room['type'])) ?></td>
                    <td><?= (int) $room['nights'] ?></td>
                    <td><?= e(number_format($room['revenue'], 0, '.', ' ')) ?> <?= e(t('som')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../views/footer.php'; ?>
