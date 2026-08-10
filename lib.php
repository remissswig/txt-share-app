<?php
declare(strict_types=1);

$config = require __DIR__ . '/config.php';
session_name($config['session_name']);
session_start();

const STORAGE_DIR = __DIR__ . '/../storage';
const UPLOAD_DIR = STORAGE_DIR . '/uploads';
const DB_FILE = STORAGE_DIR . '/app.sqlite';

function init_app(): void
{
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0750, true);
    }
    db()->exec(
        'CREATE TABLE IF NOT EXISTS files (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            original_name TEXT NOT NULL,
            stored_name TEXT NOT NULL,
            sha256 TEXT NOT NULL UNIQUE,
            size INTEGER NOT NULL,
            token TEXT NOT NULL UNIQUE,
            imported_at TEXT NOT NULL,
            updated_at TEXT
        )'
    );
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    if (!is_dir(STORAGE_DIR)) {
        mkdir(STORAGE_DIR, 0750, true);
    }
    $pdo = new PDO('sqlite:' . DB_FILE);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $pdo;
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function is_logged_in(): bool
{
    return !empty($_SESSION['admin_logged_in']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: /login.php');
        exit;
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $posted = $_POST['csrf_token'] ?? '';
    if (!is_string($posted) || !hash_equals(csrf_token(), $posted)) {
        http_response_code(400);
        exit('请求校验失败，请返回重试。');
    }
}

function flash(?string $message = null, string $type = 'info'): ?array
{
    if ($message !== null) {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
        return null;
    }
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function base_url(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? '114567.xyz';
    return $scheme . '://' . $host;
}

function download_url(string $token): string
{
    return base_url() . '/d/' . rawurlencode($token);
}

function new_token(): string
{
    do {
        $token = bin2hex(random_bytes(16));
        $stmt = db()->prepare('SELECT COUNT(*) FROM files WHERE token = ?');
        $stmt->execute([$token]);
    } while ((int)$stmt->fetchColumn() > 0);
    return $token;
}

function clean_filename(string $name): string
{
    $name = basename(str_replace('\\', '/', $name));
    $name = trim($name);
    return $name !== '' ? $name : 'untitled.txt';
}

function active_nav(string $path): string
{
    $current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    return $current === $path ? ' class="active"' : '';
}

function render_header(string $title, bool $minimal = false): void
{
    global $config;
    $flash = flash();
    ?>
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> - <?= e($config['app_name']) ?></title>
    <link rel="stylesheet" href="/assets/style.css?v=20260810-ui2">
</head>
<body>
<main class="shell">
    <?php if (!$minimal): ?>
        <header class="topbar">
            <a class="brand" href="/">
                <span class="brand-mark">TXT</span>
                <span><?= e($config['app_name']) ?></span>
            </a>
            <?php if (is_logged_in()): ?>
                <nav class="nav">
                    <a<?= active_nav('/upload.php') ?> href="/upload.php">导入</a>
                    <a<?= active_nav('/files.php') ?> href="/files.php">文件查询</a>
                    <a href="/logout.php">退出</a>
                </nav>
            <?php endif; ?>
        </header>
    <?php endif; ?>
    <?php if ($flash): ?>
        <div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>
    <?php
}

function render_footer(): void
{
    ?>
</main>
</body>
</html>
    <?php
}

init_app();
