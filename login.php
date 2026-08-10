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

render_header('登录');
?>
<section class="panel narrow">
    <h1>后台登录</h1>
    <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>
            管理员密码
            <input type="password" name="password" autofocus required>
        </label>
        <button type="submit">登录</button>
    </form>
</section>
<?php render_footer(); ?>
