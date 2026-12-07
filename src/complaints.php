<?php
declare(strict_types=1);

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
 * remove  — фото удаляется вместе с файлом; связанные жалобы удаляются каскадно;
 * dismiss — фото остаётся, жалоба закрывается с комментарием.
 */
function resolve_photo_report(int $reportId, string $decision, string $comment): bool
{
    $pdo = db();
    $stmt = $pdo->prepare("SELECT photo_id FROM photo_reports WHERE id = ? AND status = 'open'");
    $stmt->execute([$reportId]);
    $report = $stmt->fetch();
    if (!$report) {
        return false;
    }

    if ($decision === 'remove') {
        $photoId = (int) $report['photo_id'];
        $stmt = $pdo->prepare('SELECT file_path FROM hostel_photos WHERE id = ?');
        $stmt->execute([$photoId]);
        $photo = $stmt->fetch();
        if (!$photo) {
            return false;
        }

        $pdo->prepare('DELETE FROM hostel_photos WHERE id = ?')->execute([$photoId]);
        $path = $GLOBALS['APP_CONFIG']['upload_dir'] . '/' . $photo['file_path'];
        if (is_file($path)) {
            unlink($path);
        }
        return true;
    }

    if ($decision === 'dismiss') {
        return $pdo->prepare("UPDATE photo_reports SET status = 'resolved', admin_decision = ? WHERE id = ?")
            ->execute([$comment !== '' ? $comment : null, $reportId]);
    }

    return false;
}
