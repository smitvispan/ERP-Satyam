#!/usr/bin/env bash
set -e

PORT="${PORT:-10000}"
sed -ri "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/*.conf

export LOG_CHANNEL="${LOG_CHANNEL:-stderr}"

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    export DB_DATABASE="/var/www/html/database/database.sqlite"
    export SESSION_DRIVER="${SESSION_DRIVER:-file}"
    export CACHE_STORE="${CACHE_STORE:-file}"
    touch "${DB_DATABASE}"
fi

php artisan config:clear
php artisan migrate --force || true
php artisan db:seed --class=SatyamDemoSeeder --force || true

chown -R www-data:www-data /var/www/html/database /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/database /var/www/html/storage /var/www/html/bootstrap/cache

exec apache2-foreground
