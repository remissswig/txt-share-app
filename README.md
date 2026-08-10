# TXT Share App

一个轻量 PHP + SQLite 的 TXT 文件导入和公开下载后台。

## 功能

- 后台管理员密码登录
- 批量导入多个 `.txt` 文件
- 导入完成后自动下载本次链接清单，文件名格式为 `YYYY-MM-DD-时间戳.txt`
- 清单按“成功链接 / 重复链接 / 导入失败”分类
- 同一个文件重复导入时保持原下载链接不变
- 文件查询页支持文件名称模糊查询
- 文件查询页显示导入日期、文件名、下载链接
- 每行支持复制链接、更新链接、删除文件
- 查询页分页，默认每页 25 条
- 文件存储在 `storage/uploads`，不直接暴露给浏览器

## 一键部署

在服务器上克隆或解压本项目后，进入项目目录执行：

```bash
sudo DOMAIN=example.com ADMIN_PASSWORD='你的后台密码' bash deploy.sh
```

可选参数：

```bash
sudo DOMAIN=example.com \
  ADMIN_PASSWORD='你的后台密码' \
  APP_ROOT=/www/wwwroot/example.com \
  PHP_SOCKET=/tmp/php-cgi-82.sock \
  PHP_SERVICE=php-fpm-82 \
  ENABLE_HTTPS=1 \
  bash deploy.sh
```

脚本会自动完成：

- 生成 `config.php` 管理员密码哈希
- 复制代码到 `${APP_ROOT}/public`
- 创建 `${APP_ROOT}/storage/uploads`
- 配置 Nginx 站点
- 设置 PHP `max_file_uploads = 200`
- 重载 PHP-FPM 和 Nginx
- 当 `ENABLE_HTTPS=1` 时，尝试用 Certbot 签发 Let’s Encrypt 证书并启用 HTTPS

## 手动生成管理员密码哈希

```bash
php -r "echo password_hash('你的后台密码', PASSWORD_DEFAULT), PHP_EOL;"
```

然后把 `config.php` 中的 `__ADMIN_PASSWORD_HASH__` 替换为生成的哈希。

## Nginx 下载链接规则

如果手动配置 Nginx，需要包含：

```nginx
location /d/ {
    rewrite "^/d/([a-f0-9]{32})$" /download.php?token=$1 last;
    return 404;
}
```
