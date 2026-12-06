#!/bin/sh
set -eu

APP_PORT="${PORT:-8080}"

# Railway supplies PORT dynamically. Configure Apache when the container starts.
sed -ri "s/^Listen [0-9]+$/Listen ${APP_PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${APP_PORT}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p \
    storage/app/private/predictions \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache

php artisan config:clear
php artisan migrate --force
php artisan storage:link >/dev/null 2>&1 || true
php artisan view:cache

exec apache2-foreground

