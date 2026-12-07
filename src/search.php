<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/hostels.php';
require_once __DIR__ . '/rooms.php';

date_default_timezone_set('Asia/Bishkek');

const MAX_NIGHTS = 30;
// Расстояние считается от центра Бишкека (площадь Ала-Тоо)
const CITY_CENTER = [42.8746, 74.5698];

function valid_date(string $d): bool
{
    $dt = DateTime::createFromFormat('!Y-m-d', $d);
    return $dt !== false && $dt->format('Y-m-d') === $d;
}

/** Проверка дат заезда и выезда. Возвращает ключ ошибки или null. */
function check_dates(string $in, string $out): ?string
{
    if (!valid_date($in) || !valid_date($out)) {
        return 'error_dates';
    }
    if ($in < date('Y-m-d')) {
        return 'error_date_past';
    }
    $nights = (int) round((strtotime($out) - strtotime($in)) / 86400);
    if ($nights < 1 || $nights > MAX_NIGHTS) {
        return 'error_nights';
    }
    return null;
}

/**
 * SQL: сколько броней и активных проживаний пересекаются с датами.
 * Работает с алиасом комнаты r. Суффикс нужен, чтобы имена параметров не повторялись.
 */
function busy_sql(string $s): string
{
    return "((SELECT COUNT(*) FROM bookings bk WHERE bk.room_id = r.id AND bk.status = 'confirmed'
              AND bk.check_in < :co_{$s}_a AND bk.check_out > :ci_{$s}_a)
           + (SELECT COUNT(*) FROM stays st WHERE st.room_id = r.id AND st.status = 'active'
              AND st.check_in < :co_{$s}_b AND st.check_out > :ci_{$s}_b))";
}

function busy_params(string $s, string $in, string $out): array
{
    return [
        "ci_{$s}_a" => $in, "co_{$s}_a" => $out,
        "ci_{$s}_b" => $in, "co_{$s}_b" => $out,
    ];
}

/**
 * Свободные единицы комнаты. Общая комната — каждое место отдельно,
 * приватная и люкс — целиком (1 или 0).
 */
function free_units(array $room): int
{
    if ($room['type'] === 'dorm') {
        return max(0, (int) $room['beds'] - (int) $room['busy']);
    }
    return (int) $room['busy'] === 0 ? 1 : 0;
}

/**
 * Поиск свободных комнат. Фильтры уже проверены на странице.
 * Возвращает список хостелов, в каждом — подходящие свободные комнаты.
 */
function search_rooms(array $f): array
{
    $params = busy_params('s', $f['check_in'], $f['check_out']);
    $params['clat1'] = CITY_CENTER[0];
    $params['clat2'] = CITY_CENTER[0];
    $params['clng']  = CITY_CENTER[1];

    $where = ["h.is_published = 1", "o.status = 'verified'"];

    if ($f['price_min'] !== null) {
        $where[] = 'r.price_per_night >= :pmin';
        $params['pmin'] = $f['price_min'];
    }
    if ($f['price_max'] !== null) {
        $where[] = 'r.price_per_night <= :pmax';
        $params['pmax'] = $f['price_max'];
    }
    if ($f['type'] !== '') {
        $where[] = 'r.type = :rtype';
        $params['rtype'] = $f['type'];
    }
    if ($f['gender'] !== '') {
        $where[] = 'r.gender = :rgender';
        $params['rgender'] = $f['gender'];
    }
    foreach (['non_smoking', 'pets_allowed', 'wheelchair_access'] as $col) {
        if (!empty($f[$col])) {
            $where[] = "r.{$col} = 1";
        }
    }
    foreach (array_values($f['amenities']) as $i => $am) {
        $where[] = "FIND_IN_SET(:am{$i}, COALESCE(r.amenities, '')) > 0";
        $params["am{$i}"] = $am;
    }

    $distance = "ROUND(6371 * 2 * ASIN(SQRT(
        POWER(SIN(RADIANS(h.latitude - :clat1) / 2), 2)
        + COS(RADIANS(:clat2)) * COS(RADIANS(h.latitude)) * POWER(SIN(RADIANS(h.longitude - :clng) / 2), 2)
    )), 2)";

    $having = ["((r.type = 'dorm' AND r.beds > busy) OR (r.type <> 'dorm' AND busy = 0))"];
    if ($f['radius'] !== null) {
        $having[] = 'dist <= :rad';
        $params['rad'] = $f['radius'];
    }

    $sql = "SELECT r.*, h.id AS hid, h.name AS hname, h.address AS haddr,
                   " . busy_sql('s') . " AS busy,
                   {$distance} AS dist
            FROM rooms r
            JOIN hostels h ON h.id = r.hostel_id
            JOIN owners o ON o.id = h.owner_id
            WHERE " . implode(' AND ', $where) . "
            HAVING " . implode(' AND ', $having) . "
            ORDER BY dist, r.price_per_night";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    $hostels = [];
    foreach ($stmt->fetchAll() as $row) {
        $hid = (int) $row['hid'];
        if (!isset($hostels[$hid])) {
            $hostels[$hid] = [
                'id'        => $hid,
                'name'      => $row['hname'],
                'address'   => $row['haddr'],
                'distance'  => (float) $row['dist'],
                'min_price' => (float) $row['price_per_night'],
                'rooms'     => [],
            ];
        }
        $hostels[$hid]['min_price'] = min($hostels[$hid]['min_price'], (float) $row['price_per_night']);
        $row['free'] = free_units($row);
        $hostels[$hid]['rooms'][] = $row;
    }

    return array_values($hostels);
}

/** Хостел виден гостям только если он опубликован и владелец проверен. */
function hostel_public(int $hostelId): ?array
{
    $stmt = db()->prepare("
        SELECT h.* FROM hostels h
        JOIN owners o ON o.id = h.owner_id
        WHERE h.id = ? AND h.is_published = 1 AND o.status = 'verified'
    ");
    $stmt->execute([$hostelId]);
    return $stmt->fetch() ?: null;
}

/** Комнаты хостела с количеством свободных мест на выбранные даты. */
function hostel_rooms_for_dates(int $hostelId, string $in, string $out): array
{
    $params = busy_params('h', $in, $out) + ['hid' => $hostelId];
    $stmt = db()->prepare('SELECT r.*, ' . busy_sql('h') . ' AS busy FROM rooms r WHERE r.hostel_id = :hid ORDER BY r.number');
    $stmt->execute($params);
    $rooms = $stmt->fetchAll();
    foreach ($rooms as &$room) {
        $room['free'] = free_units($room);
    }
    return $rooms;
}
