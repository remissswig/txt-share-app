<?php
require __DIR__ . '/lib.php';

$token = $_GET['token'] ?? '';
if (!is_string($token) || !preg_match('/^[a-f0-9]{32}$/', $token)) {
    http_response_code(404);
    exit('文件不存在');
}

$stmt = db()->prepare('SELECT * FROM files WHERE token = ?');
$stmt->execute([$token]);
$file = $stmt->fetch();
if (!$file) {
    http_response_code(404);
    exit('文件不存在');
}

$path = UPLOAD_DIR . '/' . $file['stored_name'];
if (!is_file($path)) {
    http_response_code(404);
    exit('文件不存在');
}

header('Content-Type: text/plain; charset=utf-8');
header('Content-Length: ' . filesize($path));
header('Content-Disposition: attachment; filename="' . rawurlencode($file['original_name']) . '"; filename*=UTF-8\'\'' . rawurlencode($file['original_name']));
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
