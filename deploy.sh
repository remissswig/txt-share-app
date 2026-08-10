#!/usr/bin/env bash
set -euo pipefail

if [ "$(id -u)" -ne 0 ]; then
  echo "Please run as root: sudo DOMAIN=example.com ADMIN_PASSWORD='password' bash deploy.sh" >&2
  exit 1
fi

if [ -z "${DOMAIN:-}" ]; then
  echo "DOMAIN is required." >&2
  exit 1
fi

if [ -z "${ADMIN_PASSWORD:-}" ]; then
  echo "ADMIN_PASSWORD is required." >&2
  exit 1
fi

APP_ROOT="${APP_ROOT:-/www/wwwroot/$DOMAIN}"
PUBLIC_DIR="$APP_ROOT/public"
STORAGE_DIR="$APP_ROOT/storage"
PHP_SOCKET="${PHP_SOCKET:-/tmp/php-cgi-82.sock}"
PHP_SERVICE="${PHP_SERVICE:-php-fpm-82}"
NGINX_CONF="${NGINX_CONF:-/www/server/panel/vhost/nginx/$DOMAIN.conf}"
WEB_USER="${WEB_USER:-www}"
WEB_GROUP="${WEB_GROUP:-www}"
ENABLE_HTTPS="${ENABLE_HTTPS:-0}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

if ! command -v php >/dev/null 2>&1; then
  echo "PHP is required." >&2
  exit 1
fi

mkdir -p "$PUBLIC_DIR" "$STORAGE_DIR/uploads" "$(dirname "$NGINX_CONF")"

tar --exclude='./.git' --exclude='./storage' --exclude='./deploy.sh' \
  -C "$SCRIPT_DIR" -cf - . | tar -C "$PUBLIC_DIR" -xf -

ADMIN_HASH="$(php -r 'echo password_hash($argv[1], PASSWORD_DEFAULT);' "$ADMIN_PASSWORD")"
sed -i "s#__ADMIN_PASSWORD_HASH__#$ADMIN_HASH#g" "$PUBLIC_DIR/config.php"

chown -R "$WEB_USER:$WEB_GROUP" "$APP_ROOT"
chmod 750 "$STORAGE_DIR" "$STORAGE_DIR/uploads"
find "$PUBLIC_DIR" -type f -name '*.php' -exec chmod 640 {} \;
find "$PUBLIC_DIR" -type f ! -name '*.php' -exec chmod 644 {} \;

if [ -f /www/server/php/82/etc/php.ini ]; then
  if grep -q '^max_file_uploads' /www/server/php/82/etc/php.ini; then
    sed -i 's/^max_file_uploads.*/max_file_uploads = 200/' /www/server/php/82/etc/php.ini
  else
    printf '\nmax_file_uploads = 200\n' >> /www/server/php/82/etc/php.ini
  fi
fi

if [ -f /www/server/php/82/etc/php-cli.ini ]; then
  if grep -q '^max_file_uploads' /www/server/php/82/etc/php-cli.ini; then
    sed -i 's/^max_file_uploads.*/max_file_uploads = 200/' /www/server/php/82/etc/php-cli.ini
  else
    printf '\nmax_file_uploads = 200\n' >> /www/server/php/82/etc/php-cli.ini
  fi
fi

cat > "$NGINX_CONF" <<NGINX
server
{
    listen 80;
    server_name $DOMAIN;
    index index.php index.html index.htm;
    root $PUBLIC_DIR;
    client_max_body_size 100m;

    location ^~ /.well-known/acme-challenge/ {
        root $PUBLIC_DIR;
        allow all;
    }

    location /d/ {
        rewrite "^/d/([a-f0-9]{32})$" /download.php?token=\$1 last;
        return 404;
    }

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ [^/]\\.php(/|$)
    {
        try_files \$uri =404;
        fastcgi_pass unix:$PHP_SOCKET;
        fastcgi_index index.php;
        include fastcgi.conf;
        include pathinfo.conf;
    }

    location ~* /(storage|runtime|\\.git|\\.svn|\\.env) {
        return 404;
    }

    location ~* \\.(css|js|png|jpg|jpeg|gif|ico)$ {
        expires 12h;
        access_log off;
    }

    access_log /www/wwwlogs/$DOMAIN.log;
    error_log /www/wwwlogs/$DOMAIN.error.log;
}
NGINX

if command -v systemctl >/dev/null 2>&1; then
  systemctl reload "$PHP_SERVICE" 2>/dev/null || systemctl restart "$PHP_SERVICE" 2>/dev/null || true
fi
if [ -x "/etc/init.d/$PHP_SERVICE" ]; then
  "/etc/init.d/$PHP_SERVICE" reload || "/etc/init.d/$PHP_SERVICE" restart || true
fi

nginx -t
nginx -s reload

if [ "$ENABLE_HTTPS" = "1" ]; then
  if ! command -v certbot >/dev/null 2>&1; then
    apt-get update
    DEBIAN_FRONTEND=noninteractive apt-get install -y certbot
  fi
  certbot certonly --webroot -w "$PUBLIC_DIR" -d "$DOMAIN" \
    --agree-tos --non-interactive --register-unsafely-without-email \
    --preferred-challenges http --keep-until-expiring

  cat > "$NGINX_CONF" <<NGINX
server
{
    listen 80;
    server_name $DOMAIN;
    root $PUBLIC_DIR;

    location ^~ /.well-known/acme-challenge/ {
        root $PUBLIC_DIR;
        allow all;
    }

    location / {
        return 301 https://\$host\$request_uri;
    }

    access_log /www/wwwlogs/$DOMAIN.log;
    error_log /www/wwwlogs/$DOMAIN.error.log;
}

server
{
    listen 443 ssl;
    http2 on;
    server_name $DOMAIN;
    index index.php index.html index.htm;
    root $PUBLIC_DIR;
    client_max_body_size 100m;

    ssl_certificate /etc/letsencrypt/live/$DOMAIN/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/$DOMAIN/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers EECDH+CHACHA20:EECDH+AES128:EECDH+AES256:!MD5;
    ssl_prefer_server_ciphers on;
    ssl_session_cache shared:SSL$DOMAIN:10m;
    ssl_session_timeout 10m;
    add_header Strict-Transport-Security "max-age=31536000" always;

    location ^~ /.well-known/acme-challenge/ {
        root $PUBLIC_DIR;
        allow all;
    }

    location /d/ {
        rewrite "^/d/([a-f0-9]{32})$" /download.php?token=\$1 last;
        return 404;
    }

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ [^/]\\.php(/|$)
    {
        try_files \$uri =404;
        fastcgi_pass unix:$PHP_SOCKET;
        fastcgi_index index.php;
        include fastcgi.conf;
        include pathinfo.conf;
    }

    location ~* /(storage|runtime|\\.git|\\.svn|\\.env) {
        return 404;
    }

    location ~* \\.(css|js|png|jpg|jpeg|gif|ico)$ {
        expires 12h;
        access_log off;
    }

    access_log /www/wwwlogs/$DOMAIN.log;
    error_log /www/wwwlogs/$DOMAIN.error.log;
}
NGINX
  nginx -t
  nginx -s reload
fi

echo "Deployment finished: http://$DOMAIN/login.php"
