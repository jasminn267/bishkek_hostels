<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

// Допустимые типы документов: MIME => расширение файла
const DOC_TYPES = [
    'application/pdf' => 'pdf',
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
];

/**
 * Сохраняет документ владельца и ставит заявку в очередь проверки.
 * Возвращает ключ ошибки перевода или null при успехе.
 */
function store_owner_document(int $ownerId, array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return 'error_file_missing';
    }
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK) {
        return 'error_file_upload';
    }
    if (($file['size'] ?? 0) > $GLOBALS['APP_CONFIG']['max_upload_bytes']) {
        return 'error_file_size';
    }

    // Тип проверяем по содержимому файла, а не по имени
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(DOC_TYPES[$mime])) {
        return 'error_file_type';
    }

    $dir = $GLOBALS['APP_CONFIG']['private_dir'] . '/owners/' . $ownerId;
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
        return 'error_file_upload';
    }

    // Случайное имя, чтобы нельзя было угадать путь
    $name = bin2hex(random_bytes(16)) . '.' . DOC_TYPES[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return 'error_file_upload';
    }

    $relative = 'owners/' . $ownerId . '/' . $name;
    db()->prepare('INSERT INTO owner_verifications (owner_id, document_path) VALUES (?, ?)')
        ->execute([$ownerId, $relative]);
    db()->prepare("UPDATE owners SET status = 'pending' WHERE id = ?")
        ->execute([$ownerId]);

    return null;
}

/** Заявка владельца, которая сейчас на проверке, или null. */
function pending_verification(int $ownerId): ?array
{
    $stmt = db()->prepare(
        "SELECT * FROM owner_verifications WHERE owner_id = ? AND status = 'pending' ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute([$ownerId]);
    return $stmt->fetch() ?: null;
}

/** Последняя заявка владельца (любого статуса) или null. */
function latest_verification(int $ownerId): ?array
{
    $stmt = db()->prepare(
        'SELECT * FROM owner_verifications WHERE owner_id = ? ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute([$ownerId]);
    return $stmt->fetch() ?: null;
}

/** Все заявки, которые ждут решения администратора. */
function pending_verifications(): array
{
    return db()->query("
        SELECT ov.id, ov.document_path, ov.created_at,
               o.full_name, o.email, o.phone
        FROM owner_verifications ov
        JOIN owners o ON o.id = ov.owner_id
        WHERE ov.status = 'pending'
        ORDER BY ov.created_at
    ")->fetchAll();
}

/**
 * Решение администратора: подтвердить или отклонить.
 * Обе записи меняются в одной транзакции, чтобы статусы не разошлись.
 */
function review_verification(int $verificationId, string $decision, ?string $comment): bool
{
    if (!in_array($decision, ['verified', 'rejected'], true)) {
        return false;
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            "SELECT owner_id FROM owner_verifications WHERE id = ? AND status = 'pending' FOR UPDATE"
        );
        $stmt->execute([$verificationId]);
        $row = $stmt->fetch();
        if (!$row) {
            $pdo->rollBack();
            return false;
        }

        $pdo->prepare(
            'UPDATE owner_verifications SET status = ?, admin_comment = ?, reviewed_at = NOW() WHERE id = ?'
        )->execute([$decision, $comment !== '' ? $comment : null, $verificationId]);

        $pdo->prepare('UPDATE owners SET status = ? WHERE id = ?')
            ->execute([$decision, $row['owner_id']]);

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
