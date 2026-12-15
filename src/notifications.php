<?php
declare(strict_types=1);

/**
 * Уведомления. Одна таблица обслуживает все роли: кому адресовано сообщение,
 * задают recipient_type ('owner', 'user', 'admin') и recipient_id.
 *
 * Уведомление создаётся там же, где происходит событие: новая бронь,
 * отмена, отзыв, ответ владельца, решение администратора по фотографии.
 */

/** Создать уведомление. Ошибку намеренно не поднимаем: событие важнее записи о нём. */
function notify(string $type, int $id, string $kind, string $title, ?string $body = null, ?string $link = null): void
{
    try {
        db()->prepare('INSERT INTO notifications (recipient_type, recipient_id, kind, title, body, link)
                       VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$type, $id, $kind, mb_substr($title, 0, 160), $body === null ? null : mb_substr($body, 0, 400), $link]);
    } catch (PDOException $e) {
        // Если таблицы ещё нет (база не обновлена), работа сайта не должна прерываться
    }
}

/** Сколько непрочитанных — для значка в шапке. */
function unread_count(string $type, int $id): int
{
    try {
        $stmt = db()->prepare('SELECT COUNT(*) FROM notifications
                               WHERE recipient_type = ? AND recipient_id = ? AND is_read = 0');
        $stmt->execute([$type, $id]);
        return (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

function notifications_for(string $type, int $id, int $limit = 50): array
{
    try {
        $stmt = db()->prepare('SELECT * FROM notifications
                               WHERE recipient_type = ? AND recipient_id = ?
                               ORDER BY created_at DESC, id DESC
                               LIMIT ' . (int) $limit);
        $stmt->execute([$type, $id]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

/** Отметить всё прочитанным — когда человек открыл страницу уведомлений. */
function mark_all_read(string $type, int $id): void
{
    db()->prepare('UPDATE notifications SET is_read = 1
                   WHERE recipient_type = ? AND recipient_id = ? AND is_read = 0')
        ->execute([$type, $id]);
}

/** Владелец хостела — кому адресовать уведомление о событии в этом хостеле. */
function hostel_owner_id(int $hostelId): ?int
{
    $stmt = db()->prepare('SELECT owner_id FROM hostels WHERE id = ?');
    $stmt->execute([$hostelId]);
    $value = $stmt->fetchColumn();
    return $value === false ? null : (int) $value;
}

/** Имя гостя — чтобы в уведомлении было понятно, кто именно забронировал. */
function guest_name(int $userId): string
{
    $stmt = db()->prepare('SELECT full_name FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $name = $stmt->fetchColumn();
    return $name === false ? '' : (string) $name;
}
