# 服务器代码备份记录

- 备份日期：2026-10-20（北京时间）
- 来源服务器：20.38.6.102
- 来源目录：`/www/wwwroot/114567.xyz/public`
- 仓库：`remissswig/txt-share-app`（私有）
- 范围：全部 10 个 PHP 文件和 `assets/style.css`，保持仓库原有的根目录布局。
- 与此前仓库版本相比，业务代码一致，`config.php` 的应用名称同步为服务器当前值。
- `config.php` 中的管理员密码哈希已替换为 `__ADMIN_PASSWORD_HASH__`；恢复时通过 `deploy.sh` 的 `ADMIN_PASSWORD` 参数生成新哈希。
- 未备份：`storage/`、上传文件、SQLite 数据库、日志、TLS 证书和服务器凭证。本备份用于恢复代码，不包含业务数据。
- 保留原有 `README.md` 和 `deploy.sh`，部署步骤见 README。
- 验证：服务器上全部 10 个 PHP 文件通过 PHP 8.2 语法检查；源文件校验和见 `backup-source-manifest.json`（配置文件校验和对应脱敏后的副本）。
