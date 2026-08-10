<?php
require __DIR__ . '/lib.php';
require_login();

$query = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;
$where = '';
$params = [];

if ($query !== '') {
    $where = "WHERE original_name LIKE ? ESCAPE '\\'";
    $params[] = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query) . '%';
}

$countStmt = db()->prepare("SELECT COUNT(*) FROM files {$where}");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$stmt = db()->prepare("SELECT * FROM files {$where} ORDER BY imported_at DESC, id DESC LIMIT {$perPage} OFFSET {$offset}");
$stmt->execute($params);
$files = $stmt->fetchAll();

$pageUrl = static function (int $targetPage) use ($query): string {
    $params = ['page' => $targetPage];
    if ($query !== '') {
        $params['q'] = $query;
    }
    return '/files.php?' . http_build_query($params);
};

render_header('文件查询');
?>
<section class="page-head compact-head">
    <div>
        <p class="eyebrow">文件管理</p>
        <h1>文件查询</h1>
    </div>
    <div class="head-actions">
        <span class="stat-badge"><?= number_format($total) ?> 个文件</span>
        <a class="button primary" href="/upload.php">导入文件</a>
    </div>
</section>

<section class="panel files-panel">
    <form method="get" class="filter-bar">
        <label class="search-box">
            <span class="search-label">文件名称</span>
            <input type="search" name="q" value="<?= e($query) ?>" placeholder="输入文件名模糊查询">
        </label>
        <div class="filter-actions">
            <button type="submit" class="button primary">查询</button>
            <?php if ($query !== ''): ?>
                <a class="button ghost" href="/files.php">清空</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="table-meta">
        <span>每页 25 条</span>
        <span>第 <?= number_format($page) ?> / <?= number_format($totalPages) ?> 页</span>
        <?php if ($query !== ''): ?>
            <span>筛选：<?= e($query) ?></span>
        <?php endif; ?>
    </div>

    <div class="table-wrap">
        <table class="file-table">
            <thead>
            <tr>
                <th>导入日期</th>
                <th>文件名称</th>
                <th>公开下载链接</th>
                <th class="actions-col">操作</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$files): ?>
                <tr><td colspan="4" class="empty">没有找到文件</td></tr>
            <?php endif; ?>
            <?php foreach ($files as $file): ?>
                <?php $url = download_url($file['token']); ?>
                <tr>
                    <td class="date-cell"><?= e($file['imported_at']) ?></td>
                    <td class="name-cell">
                        <strong><?= e($file['original_name']) ?></strong>
                        <span><?= number_format((int)$file['size']) ?> bytes</span>
                    </td>
                    <td>
                        <a class="link-pill" href="<?= e($url) ?>" target="_blank" rel="noopener"><?= e($url) ?></a>
                    </td>
                    <td>
                        <div class="row-actions">
                            <button type="button" class="button small copy-link" data-link="<?= e($url) ?>">复制</button>
                            <form method="post" action="/refresh.php" onsubmit="return confirm('确定要更新这个文件的下载链接吗？旧链接会失效。');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="id" value="<?= (int)$file['id'] ?>">
                                <button type="submit" class="button small secondary">更新</button>
                            </form>
                            <form method="post" action="/delete.php" onsubmit="return confirm('确定要删除这个文件吗？文件和下载链接都会被删除。');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="id" value="<?= (int)$file['id'] ?>">
                                <button type="submit" class="button small danger">删除</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="分页">
            <?php if ($page > 1): ?>
                <a class="button ghost" href="<?= e($pageUrl($page - 1)) ?>">上一页</a>
            <?php endif; ?>
            <span>第 <?= number_format($page) ?> / <?= number_format($totalPages) ?> 页</span>
            <?php if ($page < $totalPages): ?>
                <a class="button ghost" href="<?= e($pageUrl($page + 1)) ?>">下一页</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
<script>
document.querySelectorAll('.copy-link').forEach((button) => {
    button.addEventListener('click', async () => {
        const link = button.dataset.link || '';
        try {
            await navigator.clipboard.writeText(link);
            button.textContent = '已复制';
            setTimeout(() => {
                button.textContent = '复制';
            }, 1400);
        } catch (error) {
            window.prompt('复制链接', link);
        }
    });
});
</script>
<?php render_footer(); ?>
