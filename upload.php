<?php
require __DIR__ . '/lib.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $files = $_FILES['txt_files'] ?? null;
    $added = 0;
    $kept = 0;
    $skipped = 0;
    $successLinks = [];
    $duplicateNames = [];
    $failedNames = [];

    if (is_array($files) && isset($files['name'], $files['tmp_name'], $files['error'])) {
        foreach ($files['name'] as $i => $name) {
            $name = clean_filename((string)$name);
            $tmp = (string)($files['tmp_name'][$i] ?? '');
            $error = (int)($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
                $failedNames[] = $name;
                $skipped++;
                continue;
            }
            if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'txt') {
                $failedNames[] = $name;
                $skipped++;
                continue;
            }

            $hash = hash_file('sha256', $tmp);
            $stmt = db()->prepare('SELECT id, token FROM files WHERE sha256 = ?');
            $stmt->execute([$hash]);
            $existing = $stmt->fetch();
            if ($existing) {
                $duplicateNames[] = $name;
                $kept++;
                continue;
            }

            $storedName = $hash . '.txt';
            $target = UPLOAD_DIR . '/' . $storedName;
            if (!move_uploaded_file($tmp, $target)) {
                $failedNames[] = $name;
                $skipped++;
                continue;
            }
            chmod($target, 0640);

            $insert = db()->prepare(
                'INSERT INTO files (original_name, stored_name, sha256, size, token, imported_at)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $token = new_token();
            $insert->execute([
                $name,
                $storedName,
                $hash,
                filesize($target),
                $token,
                date('Y-m-d H:i:s'),
            ]);
            $successLinks[] = download_url($token);
            $added++;
        }
    }

    $filename = date('Y-m-d') . '-' . time() . '.txt';
    $lines = [
        '导入链接清单',
        '生成时间：' . date('Y-m-d H:i:s'),
        "导入结果：成功 {$added} 个，重复 {$kept} 个，失败 {$skipped} 个。",
        '',
        '成功链接:',
    ];
    $lines = array_merge($lines, $successLinks ?: ['无']);
    $lines[] = '';
    $lines[] = '重复链接:';
    $lines = array_merge($lines, $duplicateNames ?: ['无']);
    $lines[] = '';
    $lines[] = '导入失败:';
    $lines = array_merge($lines, $failedNames ?: ['无']);

    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');
    echo implode("\r\n", $lines) . "\r\n";
    exit;
}

render_header('导入');
?>
<section class="page-head">
    <div>
        <p class="eyebrow">文件导入</p>
        <h1>导入 TXT 文件</h1>
    </div>
    <a class="button secondary" href="/files.php">查看文件</a>
</section>

<section class="panel upload-panel">
    <form method="post" enctype="multipart/form-data" class="form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label class="upload-zone">
            <span class="upload-icon">TXT</span>
            <span class="upload-title">选择一个或多个 .txt 文件</span>
            <span class="upload-meta">导入完成后会自动下载本次链接清单</span>
            <input type="file" name="txt_files[]" accept=".txt,text/plain" multiple required>
        </label>
        <div class="form-actions">
            <button type="submit" class="primary">开始导入</button>
            <a class="button muted" href="/files.php">文件查询</a>
        </div>
    </form>
</section>
<?php render_footer(); ?>
