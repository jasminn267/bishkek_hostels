<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

const MAX_PHOTOS = 10;
const PHOTO_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
];
// Координаты должны быть внутри Кыргызстана (примерные границы страны)
const KG_BOX = ['lat_min' => 39.15, 'lat_max' => 43.30, 'lng_min' => 69.20, 'lng_max' => 80.35];

/** Все хостелы владельца с количеством фото. */
function owner_hostels(int $ownerId): array
{
    $stmt = db()->prepare("
        SELECT h.*, (SELECT COUNT(*) FROM hostel_photos p WHERE p.hostel_id = h.id) AS photos
        FROM hostels h
        WHERE h.owner_id = ?
        ORDER BY h.created_at DESC
    ");
    $stmt->execute([$ownerId]);
    return $stmt->fetchAll();
}

/** Хостел, только если он принадлежит этому владельцу, иначе null. */
function find_owned_hostel(int $ownerId, int $hostelId): ?array
{
    $stmt = db()->prepare('SELECT * FROM hostels WHERE id = ? AND owner_id = ?');
    $stmt->execute([$hostelId, $ownerId]);
    return $stmt->fetch() ?: null;
}

/** Настройки хостела. Если их ещё нет, возвращаются значения по умолчанию. */
function hostel_settings(int $hostelId): array
{
    $stmt = db()->prepare('SELECT * FROM hostel_settings WHERE hostel_id = ?');
    $stmt->execute([$hostelId]);
    return $stmt->fetch() ?: [
        'accepts_online'     => 1,
        'accepts_onsite'     => 1,
        'free_cancel_hours'  => 24,
        'cancel_fee_percent' => 100,
        'quiet_from'         => null,
        'quiet_to'           => null,
        'check_in_24_7'      => 0,
    ];
}

/**
 * Фото хостела. $onlyVisible = true — без скрытых администратором по жалобе:
 * так страницу видит гость. Владелец и администратор видят все.
 */
function hostel_photos(int $hostelId, bool $onlyVisible = false): array
{
    $sql = 'SELECT * FROM hostel_photos WHERE hostel_id = ?'
         . ($onlyVisible ? ' AND is_hidden = 0' : '')
         . ' ORDER BY id';
    $stmt = db()->prepare($sql);
    $stmt->execute([$hostelId]);
    return $stmt->fetchAll();
}

/** Адрес фото для показа в браузере. Папка uploads лежит рядом с public. */
/**
 * Обложка хостела — первая не скрытая фотография.
 * Нужна карточкам в поиске и на главной; если фото нет, вернёт null.
 */
function hostel_cover(int $hostelId): ?string
{
    $stmt = db()->prepare('SELECT file_path FROM hostel_photos
                           WHERE hostel_id = ? AND is_hidden = 0
                           ORDER BY id LIMIT 1');
    $stmt->execute([$hostelId]);
    $path = $stmt->fetchColumn();
    return $path === false || $path === null ? null : (string) $path;
}

function photo_url(string $filePath): string
{
    $root = dirname(rtrim($GLOBALS['APP_CONFIG']['base_url'], '/'));
    return $root . '/uploads/' . $filePath;
}

/**
 * Проверяет и сохраняет хостел вместе с настройками.
 * Возвращает [id хостела или null, список ключей ошибок].
 */
function save_hostel(int $ownerId, ?int $hostelId, array $in): array
{
    $errors = [];

    $name        = trim((string) ($in['name'] ?? ''));
    $address     = trim((string) ($in['address'] ?? ''));
    $phone       = trim((string) ($in['phone'] ?? ''));
    $description = trim((string) ($in['description'] ?? ''));
    $lat         = filter_var($in['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
    $lng         = filter_var($in['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
    $publish     = !empty($in['is_published']) ? 1 : 0;

    if (mb_strlen($name) < 3 || mb_strlen($name) > 150) {
        $errors[] = 'error_hostel_name';
    }
    if (mb_strlen($address) < 5 || mb_strlen($address) > 255) {
        $errors[] = 'error_hostel_address';
    }
    if ($phone === '') {
        $errors[] = 'error_hostel_phone';
    }
    $b = KG_BOX;
    if ($lat === false || $lng === false
        || $lat < $b['lat_min'] || $lat > $b['lat_max']
        || $lng < $b['lng_min'] || $lng > $b['lng_max']) {
        $errors[] = 'error_hostel_coords';
    }

    // Настройки: оплата, отмена, тихие часы, заселение 24/7
    $online = !empty($in['accepts_online']) ? 1 : 0;
    $onsite = !empty($in['accepts_onsite']) ? 1 : 0;
    if ($online === 0 && $onsite === 0) {
        $errors[] = 'error_hostel_pay';
    }

    $freeHours = filter_var($in['free_cancel_hours'] ?? null, FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0, 'max_range' => 720]]);
    $feePercent = filter_var($in['cancel_fee_percent'] ?? null, FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0, 'max_range' => 100]]);
    if ($freeHours === false || $feePercent === false) {
        $errors[] = 'error_cancel_range';
    }

    $quietFrom = trim((string) ($in['quiet_from'] ?? ''));
    $quietTo   = trim((string) ($in['quiet_to'] ?? ''));
    foreach ([$quietFrom, $quietTo] as $time) {
        if ($time !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $time)) {
            $errors[] = 'error_time';
        }
    }
    $checkIn247 = !empty($in['check_in_24_7']) ? 1 : 0;

    if ($errors !== []) {
        return [null, array_values(array_unique($errors))];
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($hostelId === null) {
            $pdo->prepare(
                'INSERT INTO hostels (owner_id, name, address, latitude, longitude, phone, description, is_published)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$ownerId, $name, $address, $lat, $lng, $phone, $description !== '' ? $description : null, $publish]);
            $hostelId = (int) $pdo->lastInsertId();
        } else {
            $pdo->prepare(
                'UPDATE hostels SET name = ?, address = ?, latitude = ?, longitude = ?, phone = ?, description = ?, is_published = ?
                 WHERE id = ? AND owner_id = ?'
            )->execute([$name, $address, $lat, $lng, $phone, $description !== '' ? $description : null, $publish, $hostelId, $ownerId]);
        }

        $pdo->prepare(
            'INSERT INTO hostel_settings
                (hostel_id, accepts_online, accepts_onsite, free_cancel_hours, cancel_fee_percent, quiet_from, quiet_to, check_in_24_7)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                accepts_online = VALUES(accepts_online),
                accepts_onsite = VALUES(accepts_onsite),
                free_cancel_hours = VALUES(free_cancel_hours),
                cancel_fee_percent = VALUES(cancel_fee_percent),
                quiet_from = VALUES(quiet_from),
                quiet_to = VALUES(quiet_to),
                check_in_24_7 = VALUES(check_in_24_7)'
        )->execute([
            $hostelId, $online, $onsite, $freeHours, $feePercent,
            $quietFrom !== '' ? $quietFrom : null,
            $quietTo !== '' ? $quietTo : null,
            $checkIn247,
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return [$hostelId, []];
}

/** Загружает фото хостела владельца. Возвращает ключ ошибки или null. */
function add_hostel_photo(int $ownerId, int $hostelId, array $file): ?string
{
    if (find_owned_hostel($ownerId, $hostelId) === null) {
        return 'error_not_found';
    }
    if (count(hostel_photos($hostelId)) >= MAX_PHOTOS) {
        return 'error_photos_limit';
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return 'error_file_missing';
    }
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK) {
        return 'error_file_upload';
    }
    if (($file['size'] ?? 0) > $GLOBALS['APP_CONFIG']['max_upload_bytes']) {
        return 'error_file_size';
    }

    // Проверяем содержимое: это должна быть настоящая картинка JPG или PNG
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(PHOTO_TYPES[$mime]) || @getimagesize($file['tmp_name']) === false) {
        return 'error_photo_type';
    }

    $dir = $GLOBALS['APP_CONFIG']['upload_dir'] . '/hostels/' . $hostelId;
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
        return 'error_file_upload';
    }

    $name = bin2hex(random_bytes(16)) . '.' . PHOTO_TYPES[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return 'error_file_upload';
    }

    db()->prepare('INSERT INTO hostel_photos (hostel_id, file_path) VALUES (?, ?)')
        ->execute([$hostelId, 'hostels/' . $hostelId . '/' . $name]);

    return null;
}

/** Удаляет фото, только если оно принадлежит хостелу владельца. */
function delete_hostel_photo(int $ownerId, int $hostelId, int $photoId): bool
{
    if (find_owned_hostel($ownerId, $hostelId) === null) {
        return false;
    }
    $stmt = db()->prepare('SELECT file_path FROM hostel_photos WHERE id = ? AND hostel_id = ?');
    $stmt->execute([$photoId, $hostelId]);
    $row = $stmt->fetch();
    if (!$row) {
        return false;
    }

    db()->prepare('DELETE FROM hostel_photos WHERE id = ?')->execute([$photoId]);
    $path = $GLOBALS['APP_CONFIG']['upload_dir'] . '/' . $row['file_path'];
    if (is_file($path)) {
        unlink($path);
    }
    return true;
}

/**
 * Каталог: все опубликованные хостелы проверенных владельцев.
 * Даты не нужны — это витрина, а не поиск свободных мест.
 * $sort: 'rating' (по умолчанию), 'price', 'name'.
 */
function catalog_hostels(string $sort = 'rating'): array
{
    $orders = [
        'price'  => 'min_price IS NULL, min_price ASC',
        'name'   => 'h.name ASC',
        'rating' => 'overall IS NULL, overall DESC, reviews DESC',
    ];
    $order = isset($orders[$sort]) ? $orders[$sort] : $orders['rating'];

    $sql = "
        SELECT h.id, h.name, h.address, h.phone, h.description,
               (SELECT AVG(rs.score) FROM reviews r
                  JOIN review_scores rs ON rs.review_id = r.id
                 WHERE r.hostel_id = h.id) AS overall,
               (SELECT COUNT(*) FROM reviews r WHERE r.hostel_id = h.id) AS reviews,
               (SELECT MIN(rm.price_per_night) FROM rooms rm WHERE rm.hostel_id = h.id) AS min_price,
               (SELECT SUM(CASE WHEN rm.type = 'dorm' THEN rm.beds ELSE 1 END)
                  FROM rooms rm WHERE rm.hostel_id = h.id) AS beds
        FROM hostels h
        JOIN owners o ON o.id = h.owner_id
        WHERE h.is_published = 1 AND o.status = 'verified'
        ORDER BY $order
    ";
    // Порядок сортировки выбирается из списка выше, в запрос не попадает ввод пользователя
    return db()->query($sql)->fetchAll();
}
