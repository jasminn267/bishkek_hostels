<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/hostels.php';
require_once __DIR__ . '/rooms.php';
require_once __DIR__ . '/search.php';
require_once __DIR__ . '/reviews.php';

/*
 * Простые отчёты для владельца: что происходило в хостеле за выбранный период.
 * Пересечение дат считается в PHP — так видно формулу и не нужны функции,
 * которые в разных версиях MySQL ведут себя по-разному.
 */

/** Сколько мест продаёт комната: в общей комнате каждая кровать отдельно. */
function room_units(array $room): int
{
    return $room['type'] === 'dorm' ? (int) $room['beds'] : 1;
}

/** Сколько ночей отрезок [in, out) попадает в период [from, to]. */
function nights_in_period(string $in, string $out, string $from, string $to): int
{
    $start = max(strtotime($in), strtotime($from));
    $end   = min(strtotime($out), strtotime($to . ' +1 day'));
    if ($end <= $start) {
        return 0;
    }
    return (int) round(($end - $start) / 86400);
}

/**
 * Отчёт по хостелу за период. Null, если хостел не принадлежит владельцу
 * или даты заданы неверно.
 */
function owner_hostel_report(int $ownerId, int $hostelId, string $from, string $to): ?array
{
    if (find_owned_hostel($ownerId, $hostelId) === null) {
        return null;
    }
    if (!valid_date($from) || !valid_date($to) || $to < $from) {
        return null;
    }

    $pdo  = db();
    $days = (int) round((strtotime($to) - strtotime($from)) / 86400) + 1;

    /* --- Комнаты и вместимость --- */
    $rooms   = hostel_rooms($hostelId);
    $perRoom = [];
    $units   = 0;
    foreach ($rooms as $room) {
        $units += room_units($room);
        $perRoom[(int) $room['id']] = [
            'number'  => $room['number'],
            'type'    => $room['type'],
            'nights'  => 0,
            'revenue' => 0.0,
        ];
    }

    /* --- Брони, которые начинаются в периоде --- */
    $stmt = $pdo->prepare('SELECT * FROM bookings WHERE hostel_id = ? AND check_in BETWEEN ? AND ?');
    $stmt->execute([$hostelId, $from, $to]);
    $bookings = $stmt->fetchAll();

    $confirmed = 0;
    $cancelled = 0;
    $revenue   = 0.0;
    $online    = 0.0;
    $onsite    = 0.0;
    foreach ($bookings as $b) {
        if ($b['status'] === 'cancelled') {
            $cancelled++;
            continue;
        }
        $confirmed++;
        $amount   = (float) $b['amount'];
        $revenue += $amount;
        if ($b['payment_method'] === 'online') {
            $online += $amount;
        } else {
            $onsite += $amount;
        }
        if (isset($perRoom[(int) $b['room_id']])) {
            $perRoom[(int) $b['room_id']]['revenue'] += $amount;
        }
    }

    /* --- Проданные ночи: проживания плюс брони, по которым ещё не заселили --- */
    $sold = 0;

    $stmt = $pdo->prepare('SELECT room_id, check_in, check_out FROM stays
                           WHERE hostel_id = ? AND check_in <= ? AND check_out > ?');
    $stmt->execute([$hostelId, $to, $from]);
    foreach ($stmt->fetchAll() as $s) {
        $nights = nights_in_period($s['check_in'], $s['check_out'], $from, $to);
        $sold  += $nights;
        if (isset($perRoom[(int) $s['room_id']])) {
            $perRoom[(int) $s['room_id']]['nights'] += $nights;
        }
    }

    $stmt = $pdo->prepare("SELECT b.room_id, b.check_in, b.check_out FROM bookings b
                           WHERE b.hostel_id = ? AND b.status = 'confirmed'
                             AND b.check_in <= ? AND b.check_out > ?
                             AND NOT EXISTS (SELECT 1 FROM stays s WHERE s.booking_id = b.id)");
    $stmt->execute([$hostelId, $to, $from]);
    foreach ($stmt->fetchAll() as $b) {
        $nights = nights_in_period($b['check_in'], $b['check_out'], $from, $to);
        $sold  += $nights;
        if (isset($perRoom[(int) $b['room_id']])) {
            $perRoom[(int) $b['room_id']]['nights'] += $nights;
        }
    }

    /* --- Заселения и те, кто живёт сейчас --- */
    $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM stays WHERE hostel_id = ? AND check_in BETWEEN ? AND ?');
    $stmt->execute([$hostelId, $from, $to]);
    $checkIns = (int) $stmt->fetch()['c'];

    $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM stays WHERE hostel_id = ? AND status = 'active'");
    $stmt->execute([$hostelId]);
    $living = (int) $stmt->fetch()['c'];

    /* --- Отзывы за период --- */
    $stmt = $pdo->prepare('SELECT COUNT(DISTINCT rv.id) AS reviews, AVG(rs.score) AS avg_score
                           FROM reviews rv
                           JOIN review_scores rs ON rs.review_id = rv.id
                           WHERE rv.hostel_id = ? AND rv.created_at >= ? AND rv.created_at <= ?');
    $stmt->execute([$hostelId, $from . ' 00:00:00', $to . ' 23:59:59']);
    $reviewRow = $stmt->fetch();

    /* --- Открытые жалобы на фото --- */
    $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM photo_reports pr
                           JOIN hostel_photos hp ON hp.id = pr.photo_id
                           WHERE hp.hostel_id = ? AND pr.status = 'open'");
    $stmt->execute([$hostelId]);
    $openReports = (int) $stmt->fetch()['c'];

    uasort($perRoom, static fn(array $a, array $b): int => $b['nights'] <=> $a['nights']);

    $capacity = $units * $days;

    return [
        'from'        => $from,
        'to'          => $to,
        'days'        => $days,
        'capacity'    => $capacity,
        'sold'        => $sold,
        'occupancy'   => $capacity > 0 ? round($sold / $capacity * 100, 1) : 0.0,
        'bookings'    => count($bookings),
        'confirmed'   => $confirmed,
        'cancelled'   => $cancelled,
        'revenue'     => $revenue,
        'online'      => $online,
        'onsite'      => $onsite,
        'avg_booking' => $confirmed > 0 ? round($revenue / $confirmed, 2) : 0.0,
        'check_ins'   => $checkIns,
        'living'      => $living,
        'reviews'     => (int) $reviewRow['reviews'],
        'avg_score'   => $reviewRow['avg_score'] !== null ? round((float) $reviewRow['avg_score'], 1) : null,
        'rating'      => hostel_rating($hostelId),
        'open_reports' => $openReports,
        'per_room'    => $perRoom,
    ];
}
