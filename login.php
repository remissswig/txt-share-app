<?php
require __DIR__ . '/lib.php';

global $config;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $password = $_POST['password'] ?? '';
    if (is_string($password) && password_verify($password, $config['admin_password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        header('Location: /upload.php');
        exit;
    }
    $error = '密码不正确';
}

render_header('登录', true);
?>
<section class="auth-layout">
    <div class="auth-card">
        <div class="auth-heading">
            <span class="brand-mark large">TXT</span>
            <div>
                <p class="eyebrow">管理员入口</p>
                <h1>登录后台</h1>
            </div>
        </div>
        <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
        <form method="post" class="form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label>
                管理员密码
                <input type="password" name="password" autofocus required>
            </label>
            <button type="submit" class="primary full">登录</button>
        </form>
    </div>
</section>
<?php render_footer(); ?>
