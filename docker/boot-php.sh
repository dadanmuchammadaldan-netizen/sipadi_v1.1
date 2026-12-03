#!/bin/sh
set -eu

export COMPOSER_PROCESS_TIMEOUT=0

rm -f /var/www/bootstrap/cache/*.php

if [ ! -f /var/www/vendor/autoload.php ] || [ ! -d /var/www/vendor/laravel/pail ] || [ ! -d /var/www/vendor/laravel/reverb ]; then
    echo "Synchronizing Composer dependencies..."
    composer install --no-interaction --prefer-dist --no-progress
fi

mkdir -p \
    /var/www/storage/framework/views \
    /var/www/storage/framework/cache \
    /var/www/storage/framework/sessions \
    /var/www/storage/logs \
    /var/www/bootstrap/cache

chown -R www-data:www-data \
    /var/www/storage/framework \
    /var/www/storage/logs \
    /var/www/bootstrap/cache
chmod -R 775 \
    /var/www/storage/framework \
    /var/www/storage/logs \
    /var/www/bootstrap/cache || true

exec php-fpm
