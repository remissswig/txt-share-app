<?php
require __DIR__ . '/lib.php';
require_login();

$stmt = db()->query('SELECT * FROM files ORDER BY imported_at DESC, id DESC');
$files = $stmt->fetchAll();

render_header('文件查询');
?>
<section class="panel">
    <div class="heading-row">
        <h1>文件查询</h1>
        <a class="button secondary" href="/upload.php">继续导入</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>导入日期</th>
                <th>名称</th>
                <th>公开下载链接</th>
                <th>更新链接</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$files): ?>
                <tr><td colspan="4" class="empty">还没有导入文件</td></tr>
            <?php endif; ?>
            <?php foreach ($files as $file): ?>
                <?php $url = download_url($file['token']); ?>
                <tr>
                    <td><?= e($file['imported_at']) ?></td>
                    <td>
                        <strong><?= e($file['original_name']) ?></strong>
                        <span><?= number_format((int)$file['size']) ?> bytes</span>
                    </td>
                    <td><a class="link" href="<?= e($url) ?>" target="_blank" rel="noopener"><?= e($url) ?></a></td>
                    <td>
                        <form method="post" action="/refresh.php" onsubmit="return confirm('确定要更新这个文件的下载链接吗？旧链接会失效。');">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="id" value="<?= (int)$file['id'] ?>">
                            <button type="submit" class="small">更新链接</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php render_footer(); ?>
