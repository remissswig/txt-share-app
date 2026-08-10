<?php
require __DIR__ . '/lib.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

verify_csrf();
$id = (int)($_POST['id'] ?? 0);
$stmt = db()->prepare('UPDATE files SET token = ?, updated_at = ? WHERE id = ?');
$stmt->execute([new_token(), date('Y-m-d H:i:s'), $id]);
flash($stmt->rowCount() > 0 ? '链接已更新，旧链接已失效。' : '没有找到对应文件。', $stmt->rowCount() > 0 ? 'ok' : 'warn');
header('Location: /files.php');
exit;
