<?php
declare(strict_types=1);

require_once __DIR__ . '/notifications.php';

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/hostels.php';

const REPORT_REASON_MIN = 5;
const REPORT_REASON_MAX = 500;

/** Гость жалуется на фото. Возвращает ключ ошибки или null. */
function create_photo_report(int $userId, int $photoId, string $reason): ?string
{
    $reason = trim($reason);
    $length = mb_strlen($reason);
    if ($length < REPORT_REASON_MIN || $length > REPORT_REASON_MAX) {
        return 'error_report_reason';
    }

    $pdo = db();
    $stmt = $pdo->prepare('SELECT id FROM hostel_photos WHERE id = ?');
    $stmt->execute([$photoId]);
    if (!$stmt->fetch()) {
        return 'error_photo_not_found';
    }

    // Один открытый жалоб от одного гостя на одно фото, чтобы не было спама
    $stmt = $pdo->prepare("SELECT id FROM photo_reports WHERE photo_id = ? AND reporter_user_id = ? AND status = 'open'");
    $stmt->execute([$photoId, $userId]);
    if ($stmt->fetch()) {
        return 'error_report_exists';
    }

    $pdo->prepare('INSERT INTO photo_reports (photo_id, reporter_user_id, reason) VALUES (?, ?, ?)')
        ->execute([$photoId, $userId, $reason]);
    return null;
}

/** Открытые жалобы для администратора, самые старые сверху. */
function admin_open_photo_reports(): array
{
    $sql = "SELECT pr.id, pr.reason, pr.created_at, hp.file_path,
                   h.name AS hostel_name, u.full_name AS reporter_name
            FROM photo_reports pr
            JOIN hostel_photos hp ON hp.id = pr.photo_id
            JOIN hostels h ON h.id = hp.hostel_id
            JOIN users u ON u.id = pr.reporter_user_id
            WHERE pr.status = 'open'
            ORDER BY pr.created_at ASC";
    return db()->query($sql)->fetchAll();
}

/**
 * Решение администратора по жалобе:
 * hide    — фото скрывается от гостей, файл и запись остаются у владельца;
 * dismiss — фото остаётся как есть.
 * В обоих случаях все открытые жалобы на это фото закрываются с комментарием,
 * поэтому история решений администратора не теряется.
 */
function resolve_photo_report(int $reportId, string $decision, string $comment): bool
{
    if (!in_array($decision, ['hide', 'dismiss'], true)) {
        return false;
    }

    $pdo = db();
    $stmt = $pdo->prepare("SELECT pr.photo_id, p.hostel_id
                           FROM photo_reports pr
                           JOIN hostel_photos p ON p.id = pr.photo_id
                           WHERE pr.id = ? AND pr.status = 'open'");
    $stmt->execute([$reportId]);
    $report = $stmt->fetch();
    if (!$report) {
        return false;
    }
    $photoId  = (int) $report['photo_id'];
    $hostelId = (int) $report['hostel_id'];
    $hide     = $decision === 'hide';

    $pdo->beginTransaction();
    try {
        $pdo->prepare("
            UPDATE photo_reports
            SET status = 'resolved', admin_action = ?, admin_decision = ?, resolved_at = ?
            WHERE photo_id = ? AND status = 'open'
        ")->execute([
            $hide ? 'hidden' : 'kept',
            $comment !== '' ? $comment : null,
            date('Y-m-d H:i:s'),
            $photoId,
        ]);

        $pdo->prepare('UPDATE hostel_photos SET is_hidden = ? WHERE id = ?')
            ->execute([$hide ? 1 : 0, $photoId]);

        $ownerId = hostel_owner_id($hostelId);
        if ($ownerId !== null) {
            notify('owner', $ownerId, 'photo',
                t('notif_photo_decision'),
                $decision === 'hide' ? t('notif_photo_hidden') : t('notif_photo_kept'),
                'hostels.php');
        }

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** Закрытые жалобы: что решил администратор и когда. */
function admin_resolved_photo_reports(int $limit = 20): array
{
    $limit = max(1, min(100, $limit));
    $sql = "SELECT pr.id, pr.reason, pr.admin_decision, pr.admin_action, pr.resolved_at,
                   hp.file_path, hp.is_hidden, h.name AS hostel_name, u.full_name AS reporter_name
            FROM photo_reports pr
            JOIN hostel_photos hp ON hp.id = pr.photo_id
            JOIN hostels h ON h.id = hp.hostel_id
            JOIN users u ON u.id = pr.reporter_user_id
            WHERE pr.status = 'resolved'
            ORDER BY pr.resolved_at DESC, pr.id DESC
            LIMIT " . (int) $limit;   // приведение к числу: в строку запроса не попадёт ничего, кроме цифр
    return db()->query($sql)->fetchAll();
}

/** Скрытые по жалобе фото хостела с комментарием администратора — для владельца. */
function hidden_photos_for_owner(int $hostelId): array
{
    $stmt = db()->prepare("
        SELECT hp.id,
               (SELECT pr.admin_decision FROM photo_reports pr
                 WHERE pr.photo_id = hp.id AND pr.status = 'resolved'
                 ORDER BY pr.resolved_at DESC LIMIT 1) AS admin_decision
        FROM hostel_photos hp
        WHERE hp.hostel_id = ? AND hp.is_hidden = 1
    ");
    $stmt->execute([$hostelId]);
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $out[(int) $row['id']] = $row['admin_decision'];
    }
    return $out;
}
