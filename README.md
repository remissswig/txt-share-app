# TXT Share App

一个轻量 PHP + SQLite 的 TXT 文件导入和公开下载后台。

## 功能

- 后台管理员密码登录
- 批量导入多个 `.txt` 文件
- 同一个文件重复导入时保持原下载链接不变
- 文件查询页显示导入日期、文件名、下载链接
- 文件查询页可更新下载链接，旧链接会失效
- 文件存储在 `storage/uploads`，不直接暴露给浏览器

## 部署

1. 准备 PHP 8.x，并启用 `pdo_sqlite` / `sqlite3`。
2. 将项目放到站点 Web 根目录。
3. 确保 PHP 运行用户可写入项目上级或项目内的 `storage/` 目录。
4. 生成管理员密码哈希：

```bash
php -r "echo password_hash('你的后台密码', PASSWORD_DEFAULT), PHP_EOL;"
```

5. 把 `config.php` 中的 `__ADMIN_PASSWORD_HASH__` 替换为生成的哈希。

## Nginx 下载链接规则

如果使用 `/d/<token>` 形式的公开下载链接，需要配置类似规则：

```nginx
location /d/ {
    rewrite "^/d/([a-f0-9]{32})$" /download.php?token=$1 last;
    return 404;
}
```
