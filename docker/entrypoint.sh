#!/usr/bin/env bash
set -euo pipefail

# Asegurar estructura de directorios escribibles en volumen compartido
mkdir -p \
    /var/www/html/storage/app/private \
    /var/www/html/storage/app/public \
    /var/www/html/storage/framework/cache \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Solo el contenedor principal (php-fpm) regenera cachés y ejecuta migraciones opcionales
if [ "${1:-php-fpm}" = "php-fpm" ]; then
    php artisan package:discover --ansi --no-interaction
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache

    if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
        php artisan migrate --force
    fi
fi

exec "$@"
