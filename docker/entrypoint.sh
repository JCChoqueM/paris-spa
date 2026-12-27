#!/bin/sh
set -e

cd /var/www/html

# Ensure writable Laravel directories exist
mkdir -p \
    storage/app/backups \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

# Ensure composer vendor exists (in case it was excluded)
if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist --optimize-autoloader
fi

# Refresh Laravel package discovery & clear stale caches from Windows archive
rm -f bootstrap/cache/*.php
php artisan package:discover --ansi --no-interaction || true
php artisan config:clear --no-interaction || true
php artisan route:clear --no-interaction || true
php artisan view:clear --no-interaction || true

# Ensure storage symlink points inside container path
if [ ! -L public/storage ]; then
    rm -rf public/storage
    php artisan storage:link --no-interaction || true
fi

# Apply any pending Laravel database migrations once DB is reachable
if [ "${DB_CONNECTION:-}" = "mysql" ] && [ -n "${DB_HOST:-}" ]; then
    i=0
    until php -r '
        $h = getenv("DB_HOST") ?: "127.0.0.1";
        $p = getenv("DB_PORT") ?: "3306";
        $d = getenv("DB_DATABASE") ?: "";
        $u = getenv("DB_USERNAME") ?: "root";
        $w = getenv("DB_PASSWORD") ?: "";
        new PDO("mysql:host=$h;port=$p;dbname=$d", $u, $w, [PDO::ATTR_TIMEOUT => 2]);
    ' >/dev/null 2>&1; do
        i=$((i + 1))
        if [ "$i" -ge 15 ]; then
            echo "AVISO: base de datos no disponible tras $i intentos; se omite migrate."
            break
        fi
        sleep 2
    done
    if [ "$i" -lt 15 ]; then
        php artisan migrate --force --no-interaction || true
    fi
fi

# Ensure www-data owns any newly created cache/log files
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
