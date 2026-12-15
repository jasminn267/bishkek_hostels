<?php
declare(strict_types=1);

require __DIR__ . '/_guard.php';

admin_guard();

// Документ отдаётся только администратору и только из закрытой папки
$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT document_path FROM owner_verifications WHERE id = ?');
$stmt->execute([$id]);
$row = $stmt->fetch();

$base = realpath($GLOBALS['APP_CONFIG']['private_dir']);
$full = $row ? realpath($GLOBALS['APP_CONFIG']['private_dir'] . '/' . $row['document_path']) : false;

// Файл должен лежать внутри закрытой папки, иначе не отдаём
if ($base === false || $full === false || strncmp($full, $base . DIRECTORY_SEPARATOR, strlen($base . DIRECTORY_SEPARATOR)) !== 0) {
    http_response_code(404);
    exit('Not found');
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($full);
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($full));
header('Content-Disposition: inline');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($full);
exit;
