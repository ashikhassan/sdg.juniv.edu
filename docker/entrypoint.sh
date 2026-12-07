#!/bin/sh
set -e

cd /var/www/html

# Ensure writable Laravel runtime directories exist (e.g. when volumes are mounted)
mkdir -p \
    storage/app/public \
    storage/app/private \
    storage/fonts \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache

# Ensure public/storage symlink points to storage/app/public
if [ ! -L public/storage ]; then
    rm -rf public/storage
    ln -s ../storage/app/public public/storage
fi

# Require APP_KEY in production
if [ -z "${APP_KEY:-}" ]; then
    echo "ERROR: APP_KEY is not set. Generate one with: php artisan key:generate --show" >&2
    exit 1
fi

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "Running database migrations..."
    su-exec www-data php artisan migrate --force --no-interaction
fi

if [ "${RUN_OPTIMIZE:-true}" = "true" ]; then
    su-exec www-data php artisan optimize --no-interaction
fi

# php-fpm manages privilege dropping to www-data via pool config;
# other commands (queue:work, schedule:work, artisan) run directly as www-data.
if [ "${1:-}" = "php-fpm" ]; then
    exec "$@"
fi

exec su-exec www-data "$@"
