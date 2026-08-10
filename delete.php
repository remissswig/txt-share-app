<?php
require __DIR__ . '/lib.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

verify_csrf();
$id = (int)($_POST['id'] ?? 0);

$stmt = db()->prepare('SELECT stored_name, original_name FROM files WHERE id = ?');
$stmt->execute([$id]);
$file = $stmt->fetch();

if (!$file) {
    flash('没有找到对应文件。', 'warn');
    header('Location: /files.php');
    exit;
}

$delete = db()->prepare('DELETE FROM files WHERE id = ?');
$delete->execute([$id]);

$path = UPLOAD_DIR . '/' . $file['stored_name'];
if (is_file($path)) {
    unlink($path);
}

flash('文件已删除：' . $file['original_name'], 'ok');
header('Location: /files.php');
exit;
