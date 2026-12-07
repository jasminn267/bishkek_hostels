<?php
declare(strict_types=1);

require_once __DIR__ . '/hostels.php';

const ROOM_TYPES = ['dorm', 'private', 'suite'];
const ROOM_GENDERS = ['mixed', 'female', 'male'];
const AMENITIES = ['wifi', 'kitchen', 'washing', 'shower', 'parking', 'breakfast', 'ac', 'elevator', 'safe', 'lock'];
const MAX_ROOM_PRICE = 1000000;

/** Комнаты хостела. */
function hostel_rooms(int $hostelId): array
{
    $stmt = db()->prepare('SELECT * FROM rooms WHERE hostel_id = ? ORDER BY number');
    $stmt->execute([$hostelId]);
    return $stmt->fetchAll();
}

/** Комната, только если она относится к этому хостелу. */
function find_room(int $hostelId, int $roomId): ?array
{
    $stmt = db()->prepare('SELECT * FROM rooms WHERE id = ? AND hostel_id = ?');
    $stmt->execute([$roomId, $hostelId]);
    return $stmt->fetch() ?: null;
}

/**
 * Проверяет и сохраняет комнату.
 * Возвращает [id комнаты или null, список ключей ошибок].
 */
function save_room(int $ownerId, int $hostelId, ?int $roomId, array $in): array
{
    if (find_owned_hostel($ownerId, $hostelId) === null) {
        return [null, ['error_not_found']];
    }

    $errors = [];

    $number = trim((string) ($in['number'] ?? ''));
    if ($number === '' || mb_strlen($number) > 20) {
        $errors[] = 'error_room_number';
    } else {
        $stmt = db()->prepare('SELECT id FROM rooms WHERE hostel_id = ? AND number = ? AND id <> ?');
        $stmt->execute([$hostelId, $number, $roomId ?? 0]);
        if ($stmt->fetch()) {
            $errors[] = 'error_room_number_taken';
        }
    }

    $type = (string) ($in['type'] ?? '');
    if (!in_array($type, ROOM_TYPES, true)) {
        $errors[] = 'error_room_type';
    }

    $gender = (string) ($in['gender'] ?? '');
    if (!in_array($gender, ROOM_GENDERS, true)) {
        $errors[] = 'error_room_gender';
    }

    $beds = filter_var($in['beds'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
    if ($beds === false) {
        $errors[] = 'error_room_beds';
    }

    $price = filter_var(str_replace(',', '.', (string) ($in['price_per_night'] ?? '')), FILTER_VALIDATE_FLOAT,
        ['options' => ['min_range' => 0.01, 'max_range' => MAX_ROOM_PRICE]]);
    if ($price === false) {
        $errors[] = 'error_room_price';
    }

    if ($errors !== []) {
        return [null, array_values(array_unique($errors))];
    }

    // Удобства: оставляем только известные значения
    $selected = array_intersect(AMENITIES, (array) ($in['amenities'] ?? []));
    $amenities = $selected !== [] ? implode(',', $selected) : null;

    $nonSmoking = !empty($in['non_smoking']) ? 1 : 0;
    $pets = !empty($in['pets_allowed']) ? 1 : 0;
    $wheelchair = !empty($in['wheelchair_access']) ? 1 : 0;

    $pdo = db();
    if ($roomId === null) {
        $pdo->prepare(
            'INSERT INTO rooms (hostel_id, number, type, beds, gender, non_smoking, pets_allowed, wheelchair_access, amenities, price_per_night)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$hostelId, $number, $type, $beds, $gender, $nonSmoking, $pets, $wheelchair, $amenities, $price]);
        $roomId = (int) $pdo->lastInsertId();
    } else {
        $pdo->prepare(
            'UPDATE rooms SET number = ?, type = ?, beds = ?, gender = ?, non_smoking = ?, pets_allowed = ?,
                 wheelchair_access = ?, amenities = ?, price_per_night = ?
             WHERE id = ? AND hostel_id = ?'
        )->execute([$number, $type, $beds, $gender, $nonSmoking, $pets, $wheelchair, $amenities, $price, $roomId, $hostelId]);
    }

    return [$roomId, []];
}

/**
 * Удаляет комнату. Нельзя, если в ней есть активное проживание или будущая бронь.
 * Возвращает ключ ошибки или null при успехе.
 */
function delete_room(int $ownerId, int $hostelId, int $roomId): ?string
{
    if (find_owned_hostel($ownerId, $hostelId) === null || find_room($hostelId, $roomId) === null) {
        return 'error_not_found';
    }

    $stmt = db()->prepare("SELECT COUNT(*) AS c FROM stays WHERE room_id = ? AND status = 'active'");
    $stmt->execute([$roomId]);
    $activeStays = (int) $stmt->fetch()['c'];

    $stmt = db()->prepare("SELECT COUNT(*) AS c FROM bookings WHERE room_id = ? AND status = 'confirmed' AND check_out >= CURDATE()");
    $stmt->execute([$roomId]);
    $futureBookings = (int) $stmt->fetch()['c'];

    if ($activeStays > 0 || $futureBookings > 0) {
        return 'room_delete_blocked';
    }

    db()->prepare('DELETE FROM rooms WHERE id = ? AND hostel_id = ?')->execute([$roomId, $hostelId]);
    return null;
}
