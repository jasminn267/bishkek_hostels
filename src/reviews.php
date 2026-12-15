<?php
declare(strict_types=1);

require_once __DIR__ . '/notifications.php';

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/hostels.php';

date_default_timezone_set('Asia/Bishkek');

// Шесть параметров, все равны по весу, оценка от 0 до 10
const REVIEW_PARAMS = ['location', 'cleanliness', 'quiet', 'staff', 'amenities', 'value'];
const REVIEW_EDIT_DAYS = 3;
const REVIEW_COMMENT_MAX = 1000;

/* ---------- Заселение и выезд (владелец) ---------- */

/** Брони хостела владельца с состоянием проживания и отзывом. Null, если хостел не его. */
function owner_hostel_bookings(int $ownerId, int $hostelId): ?array
{
    if (find_owned_hostel($ownerId, $hostelId) === null) {
        return null;
    }
    $stmt = db()->prepare("
        SELECT b.*, u.full_name AS guest_name, u.phone AS guest_phone, r.number AS room_number,
               s.id AS stay_id, s.status AS stay_status, rv.id AS review_id
        FROM bookings b
        JOIN users u ON u.id = b.user_id
        JOIN rooms r ON r.id = b.room_id
        LEFT JOIN stays s ON s.booking_id = b.id
        LEFT JOIN reviews rv ON rv.stay_id = s.id
        WHERE b.hostel_id = ? AND b.status = 'confirmed'
        ORDER BY b.check_in DESC
    ");
    $stmt->execute([$hostelId]);
    return $stmt->fetchAll();
}

/** Отметка «заселён». Возвращает ключ ошибки или null. */
function owner_stay_checkin(int $ownerId, int $bookingId): ?string
{
    $pdo = db();
    $pdo->beginTransaction();
    $fail = function (string $key) use ($pdo): string {
        $pdo->rollBack();
        return $key;
    };
    try {
        $stmt = $pdo->prepare("
            SELECT b.* FROM bookings b
            JOIN hostels h ON h.id = b.hostel_id
            WHERE b.id = ? AND h.owner_id = ? AND b.status = 'confirmed'
            FOR UPDATE
        ");
        $stmt->execute([$bookingId, $ownerId]);
        $booking = $stmt->fetch();
        if (!$booking) {
            return $fail('error_not_found');
        }
        if ($booking['check_in'] > date('Y-m-d')) {
            return $fail('error_checkin_early');
        }
        $check = $pdo->prepare('SELECT id FROM stays WHERE booking_id = ?');
        $check->execute([$bookingId]);
        if ($check->fetch()) {
            return $fail('error_already_checked_in');
        }
        $pdo->prepare("
            INSERT INTO stays (hostel_id, room_id, user_id, booking_id, check_in, check_out, status)
            VALUES (?, ?, ?, ?, ?, ?, 'active')
        ")->execute([
            $booking['hostel_id'], $booking['room_id'], $booking['user_id'],
            $bookingId, $booking['check_in'], $booking['check_out'],
        ]);
        $pdo->commit();
        return null;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** Отметка «выехал». После неё гость может оставить отзыв. */
function owner_stay_checkout(int $ownerId, int $stayId): ?string
{
    $stmt = db()->prepare("
        SELECT s.id FROM stays s
        JOIN hostels h ON h.id = s.hostel_id
        WHERE s.id = ? AND h.owner_id = ? AND s.status = 'active'
    ");
    $stmt->execute([$stayId, $ownerId]);
    if (!$stmt->fetch()) {
        return 'error_not_found';
    }
    // В базе стоит проверка check_out > check_in, поэтому минимум — день после заезда
    $stmt = db()->prepare('SELECT check_in FROM stays WHERE id = ?');
    $stmt->execute([$stayId]);
    $checkIn = (string) $stmt->fetch()['check_in'];
    $today   = date('Y-m-d');
    $minOut  = date('Y-m-d', strtotime($checkIn . ' +1 day'));

    db()->prepare("UPDATE stays SET status = 'closed', check_out = ? WHERE id = ?")
        ->execute([$today > $minOut ? $today : $minOut, $stayId]);
    return null;
}

/* ---------- Отзывы (гость) ---------- */

/** Проживание, которое принадлежит этому гостю и уже закрыто. Иначе null. */
function review_stay_for_user(int $userId, int $stayId): ?array
{
    $stmt = db()->prepare("
        SELECT s.*, h.name AS hostel_name
        FROM stays s
        JOIN hostels h ON h.id = s.hostel_id
        WHERE s.id = ? AND s.user_id = ? AND s.status = 'closed'
    ");
    $stmt->execute([$stayId, $userId]);
    return $stmt->fetch() ?: null;
}

/** Отзыв на проживание с признаком, можно ли его ещё менять. */
function stay_review(int $stayId): ?array
{
    $stmt = db()->prepare("
        SELECT rv.*, (rv.created_at >= NOW() - INTERVAL " . REVIEW_EDIT_DAYS . " DAY) AS editable
        FROM reviews rv WHERE rv.stay_id = ?
    ");
    $stmt->execute([$stayId]);
    return $stmt->fetch() ?: null;
}

/** Оценки отзыва: параметр => балл. */
function review_scores(int $reviewId): array
{
    $stmt = db()->prepare('SELECT parameter, score FROM review_scores WHERE review_id = ?');
    $stmt->execute([$reviewId]);
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $out[$row['parameter']] = (int) $row['score'];
    }
    return $out;
}

/**
 * Сохраняет отзыв. Для нового отзыва проверяется закрытое проживание этого гостя.
 * Изменение разрешено только в течение трёх дней, старая версия уходит в историю.
 * Возвращает [id отзыва или null, список ключей ошибок].
 */
function save_review(int $userId, int $stayId, array $in): array
{
    $stay = review_stay_for_user($userId, $stayId);
    if ($stay === null) {
        return [null, ['error_not_found']];
    }

    $existing = stay_review($stayId);
    if ($existing !== null && !$existing['editable']) {
        return [null, ['error_review_locked']];
    }

    $errors = [];
    $scores = [];
    foreach (REVIEW_PARAMS as $param) {
        $value = filter_var($in['score_' . $param] ?? null, FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0, 'max_range' => 10]]);
        if ($value === false) {
            $errors[] = 'error_review_scores';
            break;
        }
        $scores[$param] = $value;
    }

    $comment = trim((string) ($in['comment'] ?? ''));
    if (mb_strlen($comment) > REVIEW_COMMENT_MAX) {
        $errors[] = 'error_review_comment';
    }
    if ($errors !== []) {
        return [null, array_values(array_unique($errors))];
    }
    $commentValue = $comment !== '' ? $comment : null;

    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($existing !== null) {
            // Сохраняем старую версию в историю, потом меняем
            $old = json_encode([
                'comment' => $existing['comment'],
                'scores'  => review_scores((int) $existing['id']),
            ], JSON_UNESCAPED_UNICODE);
            $pdo->prepare('INSERT INTO review_history (review_id, snapshot) VALUES (?, ?)')
                ->execute([$existing['id'], $old]);
            $reviewId = (int) $existing['id'];
            $pdo->prepare('UPDATE reviews SET comment = ? WHERE id = ?')->execute([$commentValue, $reviewId]);
            $pdo->prepare('DELETE FROM review_scores WHERE review_id = ?')->execute([$reviewId]);
        } else {
            $pdo->prepare('INSERT INTO reviews (stay_id, user_id, hostel_id, comment) VALUES (?, ?, ?, ?)')
                ->execute([$stayId, $userId, $stay['hostel_id'], $commentValue]);
            $reviewId = (int) $pdo->lastInsertId();
        }

        $insert = $pdo->prepare('INSERT INTO review_scores (review_id, parameter, score) VALUES (?, ?, ?)');
        foreach ($scores as $param => $score) {
            $insert->execute([$reviewId, $param, $score]);
        }

        $pdo->commit();

        $ownerId = hostel_owner_id((int) $stay['hostel_id']);
        if ($ownerId !== null) {
            $average = count($scores) > 0 ? round(array_sum($scores) / count($scores), 1) : null;
            notify('owner', $ownerId, 'review',
                t('notif_new_review'),
                sprintf('%s — %s', guest_name($userId), $average !== null ? $average . ' / 10' : ''),
                'owner_reviews.php');
        }

        return [$reviewId, []];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/* ---------- Рейтинг и список отзывов ---------- */

/**
 * Рейтинг хостела: общий средний балл по всем оценкам и средние по параметрам.
 * Порога по количеству отзывов нет, поэтому рейтинг показывается сразу.
 */
function hostel_rating(int $hostelId): array
{
    $stmt = db()->prepare("
        SELECT COUNT(DISTINCT r.id) AS reviews, AVG(rs.score) AS overall
        FROM reviews r
        JOIN review_scores rs ON rs.review_id = r.id
        WHERE r.hostel_id = ?
    ");
    $stmt->execute([$hostelId]);
    $total = $stmt->fetch();

    $stmt = db()->prepare("
        SELECT rs.parameter, AVG(rs.score) AS avg_score
        FROM reviews r
        JOIN review_scores rs ON rs.review_id = r.id
        WHERE r.hostel_id = ?
        GROUP BY rs.parameter
    ");
    $stmt->execute([$hostelId]);
    $byParam = [];
    foreach ($stmt->fetchAll() as $row) {
        $byParam[$row['parameter']] = round((float) $row['avg_score'], 1);
    }

    return [
        'reviews' => (int) $total['reviews'],
        'overall' => $total['overall'] !== null ? round((float) $total['overall'], 1) : null,
        'by_param' => $byParam,
    ];
}

/** Последние отзывы хостела с средним баллом каждого отзыва. */
const OWNER_REPLY_MAX = 1000;

/** Отзывы хостела для владельца. Владение проверяется в самом запросе. */
function owner_hostel_reviews(int $ownerId, int $hostelId): array
{
    $stmt = db()->prepare("
        SELECT rv.id, rv.comment, rv.owner_reply, rv.created_at, u.full_name AS author
        FROM reviews rv
        JOIN hostels h ON h.id = rv.hostel_id
        JOIN users u ON u.id = rv.user_id
        WHERE rv.hostel_id = ? AND h.owner_id = ?
        ORDER BY rv.created_at DESC
    ");
    $stmt->execute([$hostelId, $ownerId]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) {
        $scores = review_scores((int) $row['id']);
        $row['overall'] = $scores ? round(array_sum($scores) / count($scores), 1) : null;
    }
    unset($row);
    return $rows;
}

/** Сохраняет ответ владельца на отзыв своего хостела. Пустой ответ удаляет прежний. */
function save_owner_reply(int $ownerId, int $reviewId, string $reply): bool
{
    $reply = trim($reply);
    if (mb_strlen($reply) > OWNER_REPLY_MAX) {
        return false;
    }

    $pdo = db();
    $stmt = $pdo->prepare("
        SELECT rv.id FROM reviews rv
        JOIN hostels h ON h.id = rv.hostel_id
        WHERE rv.id = ? AND h.owner_id = ?
    ");
    $stmt->execute([$reviewId, $ownerId]);
    if (!$stmt->fetch()) {
        return false;
    }

    $saved = $pdo->prepare('UPDATE reviews SET owner_reply = ? WHERE id = ?')
        ->execute([$reply !== '' ? $reply : null, $reviewId]);

    if ($saved && $reply !== '') {
        $who = $pdo->prepare('SELECT rv.user_id, h.name FROM reviews rv
                              JOIN hostels h ON h.id = rv.hostel_id WHERE rv.id = ?');
        $who->execute([$reviewId]);
        if ($row = $who->fetch()) {
            notify('user', (int) $row['user_id'], 'reply',
                t('notif_owner_reply'), (string) $row['name'], 'bookings.php');
        }
    }

    return $saved;
}

/** Ответ владельца на отзыв гостя по id проживания. Null, если ответа нет. */
function review_owner_reply(int $stayId): ?string
{
    $stmt = db()->prepare('SELECT owner_reply FROM reviews WHERE stay_id = ?');
    $stmt->execute([$stayId]);
    $row = $stmt->fetch();
    if (!$row || $row['owner_reply'] === null || $row['owner_reply'] === '') {
        return null;
    }
    return (string) $row['owner_reply'];
}

function hostel_reviews(int $hostelId, int $limit = 20): array
{
    $stmt = db()->prepare("
        SELECT rv.id, rv.comment, rv.owner_reply, rv.created_at, rv.updated_at, u.full_name AS author
        FROM reviews rv
        JOIN users u ON u.id = rv.user_id
        WHERE rv.hostel_id = ?
        ORDER BY rv.created_at DESC
        LIMIT " . (int) $limit
    );
    $stmt->execute([$hostelId]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) {
        $scores = review_scores((int) $row['id']);
        $row['overall'] = $scores ? round(array_sum($scores) / count($scores), 1) : null;
        // Публично показываем только имя, без фамилии
        $row['author'] = explode(' ', trim((string) $row['author']))[0];
    }
    return $rows;
}
