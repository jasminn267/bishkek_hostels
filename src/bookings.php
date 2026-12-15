<?php
declare(strict_types=1);

require_once __DIR__ . '/notifications.php';

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/hostels.php';
require_once __DIR__ . '/rooms.php';
require_once __DIR__ . '/search.php';

/**
 * Создаёт бронь со статусом «подтверждена» (без ручной проверки).
 * Для онлайн-оплаты сразу создаётся платёж-имитация.
 * Возвращает [id брони или null, ключ ошибки или null].
 */
function create_booking(int $userId, int $hostelId, int $roomId, string $in, string $out, string $method): array
{
    if (($err = check_dates($in, $out)) !== null) {
        return [null, $err];
    }
    if (!in_array($method, ['online', 'onsite'], true)) {
        return [null, 'error_pay_method'];
    }
    if (hostel_public($hostelId) === null) {
        return [null, 'error_not_found'];
    }

    $pdo = db();
    $pdo->beginTransaction();
    $fail = function (string $key) use ($pdo): array {
        $pdo->rollBack();
        return [null, $key];
    };

    try {
        // Блокируем строку комнаты: два гостя не займут одно место одновременно
        $params = busy_params('c', $in, $out) + ['rid' => $roomId, 'hid' => $hostelId];
        $stmt = $pdo->prepare('SELECT r.*, ' . busy_sql('c') . ' AS busy FROM rooms r WHERE r.id = :rid AND r.hostel_id = :hid FOR UPDATE');
        $stmt->execute($params);
        $room = $stmt->fetch();
        if (!$room) {
            return $fail('error_not_found');
        }

        $settings = hostel_settings($hostelId);
        if ((int) $settings['accepts_' . $method] !== 1) {
            return $fail('error_pay_method');
        }
        if (free_units($room) < 1) {
            return $fail('error_no_places');
        }

        $nights = (int) round((strtotime($out) - strtotime($in)) / 86400);
        $amount = round($nights * (float) $room['price_per_night'], 2);

        $pdo->prepare(
            "INSERT INTO bookings (hostel_id, room_id, user_id, check_in, check_out, status, payment_method, amount)
             VALUES (?, ?, ?, ?, ?, 'confirmed', ?, ?)"
        )->execute([$hostelId, $roomId, $userId, $in, $out, $method, $amount]);
        $bookingId = (int) $pdo->lastInsertId();

        if ($method === 'online') {
            // Имитация оплаты: реальная карта не списывается, 3DS нет
            $pdo->prepare("INSERT INTO payments (booking_id, amount, method, status) VALUES (?, ?, 'online', 'paid')")
                ->execute([$bookingId, $amount]);
        }

        $pdo->commit();

        // Владелец должен узнать о брони, не обновляя страницу вручную
        $ownerId = hostel_owner_id($hostelId);
        if ($ownerId !== null) {
            notify('owner', $ownerId, 'booking',
                t('notif_new_booking'),
                sprintf('%s — %s, %s %s', $room['number'], guest_name($userId), $in, $out),
                'owner_bookings.php');
        }

        return [$bookingId, null];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Отмена брони гостем. Бесплатно до срока из настроек хостела, потом — процент штрафа.
 * Штраф только показывается гостю: денежные операции здесь не ведутся.
 * Возвращает [ключ ошибки или null, сумма штрафа].
 */
function cancel_booking(int $userId, int $bookingId): array
{
    $stmt = db()->prepare('SELECT * FROM bookings WHERE id = ? AND user_id = ?');
    $stmt->execute([$bookingId, $userId]);
    $booking = $stmt->fetch();
    if (!$booking) {
        return ['error_not_found', 0.0];
    }
    if ($booking['status'] !== 'confirmed') {
        return ['error_booking_not_active', 0.0];
    }

    $checkInTs = strtotime($booking['check_in'] . ' 00:00:00');
    if (time() >= $checkInTs) {
        return ['error_cancel_too_late', 0.0];
    }

    $settings = hostel_settings((int) $booking['hostel_id']);
    $deadline = $checkInTs - ((int) $settings['free_cancel_hours'] * 3600);
    $fee = time() > $deadline
        ? round((float) $booking['amount'] * (int) $settings['cancel_fee_percent'] / 100, 2)
        : 0.0;

    db()->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND user_id = ?")
        ->execute([$bookingId, $userId]);

    $ownerId = hostel_owner_id((int) $booking['hostel_id']);
    if ($ownerId !== null) {
        notify('owner', $ownerId, 'cancel',
            t('notif_cancelled'),
            sprintf('%s — %s, %s', guest_name($userId), $booking['check_in'], $booking['check_out']),
            'owner_bookings.php');
    }

    return [null, $fee];
}

/** Брони гостя с названием хостела и номером комнаты. */
function user_bookings(int $userId): array
{
    $stmt = db()->prepare('
        SELECT b.*, h.name AS hostel_name, r.number AS room_number,
               s.id AS stay_id, s.status AS stay_status, rv.id AS review_id
        FROM bookings b
        JOIN hostels h ON h.id = b.hostel_id
        JOIN rooms r ON r.id = b.room_id
        LEFT JOIN stays s ON s.booking_id = b.id
        LEFT JOIN reviews rv ON rv.stay_id = s.id
        WHERE b.user_id = ?
        ORDER BY b.check_in DESC
    ');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function is_favorite(int $userId, int $hostelId): bool
{
    $stmt = db()->prepare('SELECT 1 FROM favorites WHERE user_id = ? AND hostel_id = ?');
    $stmt->execute([$userId, $hostelId]);
    return (bool) $stmt->fetch();
}

/** Добавляет или убирает хостел из избранного. Возвращает true (добавлен), false (убран) или null (хостел недоступен). */
function toggle_favorite(int $userId, int $hostelId): ?bool
{
    if (hostel_public($hostelId) === null) {
        return null;
    }
    if (is_favorite($userId, $hostelId)) {
        db()->prepare('DELETE FROM favorites WHERE user_id = ? AND hostel_id = ?')->execute([$userId, $hostelId]);
        return false;
    }
    db()->prepare('INSERT IGNORE INTO favorites (user_id, hostel_id) VALUES (?, ?)')->execute([$userId, $hostelId]);
    return true;
}

/** Избранное гостя. Скрытые хостелы не показываются. */
function favorites_list(int $userId): array
{
    $stmt = db()->prepare('
        SELECT h.*, (SELECT MIN(r.price_per_night) FROM rooms r WHERE r.hostel_id = h.id) AS min_price
        FROM favorites f
        JOIN hostels h ON h.id = f.hostel_id
        JOIN owners o ON o.id = h.owner_id
        WHERE f.user_id = ? AND h.is_published = 1 AND o.status = \'verified\'
        ORDER BY f.created_at DESC
    ');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}
