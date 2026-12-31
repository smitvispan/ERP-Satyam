#!/usr/bin/env bash
set -e

PORT="${PORT:-10000}"
sed -ri "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/*.conf

export LOG_CHANNEL="${LOG_CHANNEL:-stderr}"

VALID_KEY=$(php -r '
$k = getenv("APP_KEY") ?: "";
if (str_starts_with($k, "base64:")) { $k = base64_decode(substr($k, 7), true) ?: ""; }
echo strlen($k) === 32 ? "1" : "0";
')
if [ "${VALID_KEY}" != "1" ]; then
    NEW_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
    export APP_KEY="${NEW_KEY}"
    if [ -f /var/www/html/.env ]; then
        sed -ri "s|^APP_KEY=.*|APP_KEY=${NEW_KEY}|g" /var/www/html/.env
    fi
fi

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
