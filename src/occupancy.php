<?php
declare(strict_types=1);

/**
 * Занятость мест: сколько коек в комнате занято и сколько свободно.
 *
 * Считаем так же, как при поиске: место занято, если на эти даты есть
 * подтверждённая бронь или активное проживание. Общая комната считается
 * по койкам, приватная и люкс — целиком.
 */

/**
 * Состояние комнат хостела на период.
 * Возвращает массив комнат с полями total, taken, free, percent.
 */
function hostel_rooms_state(int $hostelId, string $from, string $to): array
{
    $sql = 'SELECT r.*, ' . busy_sql('o') . ' AS busy
            FROM rooms r
            WHERE r.hostel_id = :hid
            ORDER BY r.number';
    $stmt = db()->prepare($sql);
    $stmt->execute(busy_params('o', $from, $to) + ['hid' => $hostelId]);

    $rooms = [];
    foreach ($stmt->fetchAll() as $room) {
        $total = $room['type'] === 'dorm' ? (int) $room['beds'] : 1;
        $taken = min($total, (int) $room['busy']);
        $room['total']   = $total;
        $room['taken']   = $taken;
        $room['free']    = $total - $taken;
        $room['percent'] = $total > 0 ? (int) round($taken / $total * 100) : 0;
        $rooms[] = $room;
    }
    return $rooms;
}

/** Итог по всему хостелу: сколько мест всего, занято и свободно. */
function hostel_beds_summary(array $rooms): array
{
    $total = 0;
    $taken = 0;
    foreach ($rooms as $room) {
        $total += $room['total'];
        $taken += $room['taken'];
    }
    return [
        'total'   => $total,
        'taken'   => $taken,
        'free'    => $total - $taken,
        'percent' => $total > 0 ? (int) round($taken / $total * 100) : 0,
    ];
}

/** Сегодняшняя ночь: с сегодня до завтра. */
function tonight(): array
{
    return [date('Y-m-d'), date('Y-m-d', strtotime('+1 day'))];
}
