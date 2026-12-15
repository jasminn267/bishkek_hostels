<?php
declare(strict_types=1);

/**
 * Сводка для администратора: кто работает на площадке и сколько она зарабатывает.
 *
 * Площадка берёт комиссию с онлайн-оплат: деньги проходят через сайт, поэтому
 * удержать процент можно сразу. Оплата на месте проходит мимо площадки,
 * поэтому в доход не идёт — её показываем отдельно, как оборот.
 */

const PLATFORM_FEE_PERCENT = 10;

/** Общие числа: сколько владельцев, хостелов, гостей, броней. */
function admin_totals(): array
{
    $pdo = db();
    $one = fn(string $sql): int => (int) $pdo->query($sql)->fetchColumn();

    return [
        'owners'          => $one('SELECT COUNT(*) FROM owners'),
        'owners_verified' => $one("SELECT COUNT(*) FROM owners WHERE status = 'verified'"),
        'owners_pending'  => $one("SELECT COUNT(*) FROM owners WHERE status = 'pending'"),
        'owners_rejected' => $one("SELECT COUNT(*) FROM owners WHERE status = 'rejected'"),
        'hostels'         => $one('SELECT COUNT(*) FROM hostels'),
        'rooms'           => $one('SELECT COUNT(*) FROM rooms'),
        'users'           => $one('SELECT COUNT(*) FROM users'),
        'bookings'        => $one("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'"),
        'cancelled'       => $one("SELECT COUNT(*) FROM bookings WHERE status = 'cancelled'"),
        'living'          => $one("SELECT COUNT(*) FROM stays WHERE status = 'active'"),
        'reviews'         => $one('SELECT COUNT(*) FROM reviews'),
        'open_reports'    => $one("SELECT COUNT(*) FROM photo_reports WHERE status = 'open'"),
    ];
}

/**
 * Деньги за период: оборот всего, онлайн-часть и комиссия площадки.
 * Берём подтверждённые брони по дате заезда.
 */
function admin_money(string $from, string $to): array
{
    $stmt = db()->prepare("
        SELECT
            COALESCE(SUM(amount), 0) AS turnover,
            COALESCE(SUM(CASE WHEN payment_method = 'online' THEN amount ELSE 0 END), 0) AS online,
            COALESCE(SUM(CASE WHEN payment_method = 'onsite' THEN amount ELSE 0 END), 0) AS onsite,
            COUNT(*) AS bookings
        FROM bookings
        WHERE status = 'confirmed' AND check_in BETWEEN ? AND ?
    ");
    $stmt->execute([$from, $to]);
    $row = $stmt->fetch();

    $online = (float) $row['online'];
    return [
        'turnover'   => (float) $row['turnover'],
        'online'     => $online,
        'onsite'     => (float) $row['onsite'],
        'bookings'   => (int) $row['bookings'],
        'fee'        => round($online * PLATFORM_FEE_PERCENT / 100, 2),
        'percent'    => PLATFORM_FEE_PERCENT,
    ];
}

/** Как работает каждый владелец: хостелы, брони, выручка, рейтинг, комиссия. */
function admin_owner_rows(string $from, string $to): array
{
    $stmt = db()->prepare("
        SELECT o.id, o.full_name, o.email, o.phone, o.status,
               COUNT(DISTINCT h.id) AS hostels,
               COUNT(DISTINCT b.id) AS bookings,
               COALESCE(SUM(CASE WHEN b.status = 'confirmed' THEN b.amount ELSE 0 END), 0) AS revenue,
               COALESCE(SUM(CASE WHEN b.status = 'confirmed' AND b.payment_method = 'online'
                                 THEN b.amount ELSE 0 END), 0) AS online,
               (SELECT AVG(rs.score) FROM reviews r
                  JOIN review_scores rs ON rs.review_id = r.id
                  JOIN hostels hh ON hh.id = r.hostel_id
                 WHERE hh.owner_id = o.id) AS rating
        FROM owners o
        LEFT JOIN hostels h ON h.owner_id = o.id
        LEFT JOIN bookings b ON b.hostel_id = h.id AND b.check_in BETWEEN :from AND :to
        GROUP BY o.id
        ORDER BY revenue DESC, o.id
    ");
    $stmt->execute(['from' => $from, 'to' => $to]);

    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $row['fee'] = round((float) $row['online'] * PLATFORM_FEE_PERCENT / 100, 2);
        $rows[] = $row;
    }
    return $rows;
}

/** Хостелы с наибольшей выручкой за период — что тянет площадку. */
function admin_top_hostels(string $from, string $to, int $limit = 5): array
{
    $stmt = db()->prepare("
        SELECT h.name, o.full_name AS owner_name,
               COUNT(b.id) AS bookings,
               COALESCE(SUM(b.amount), 0) AS revenue
        FROM hostels h
        JOIN owners o ON o.id = h.owner_id
        LEFT JOIN bookings b ON b.hostel_id = h.id
             AND b.status = 'confirmed' AND b.check_in BETWEEN :from AND :to
        GROUP BY h.id
        ORDER BY revenue DESC
        LIMIT " . (int) $limit);
    $stmt->execute(['from' => $from, 'to' => $to]);
    return $stmt->fetchAll();
}
