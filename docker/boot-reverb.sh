#!/bin/sh
set -eu

export COMPOSER_PROCESS_TIMEOUT=0

rm -f /var/www/bootstrap/cache/*.php

echo "Waiting for Composer dependencies before starting Reverb..."
attempts=0
while { [ ! -f /var/www/vendor/autoload.php ] || [ ! -d /var/www/vendor/laravel/pail ] || [ ! -d /var/www/vendor/laravel/reverb ]; } && [ "$attempts" -lt 60 ]; do
    sleep 2
    attempts=$((attempts + 1))
done

if [ ! -f /var/www/vendor/autoload.php ] || [ ! -d /var/www/vendor/laravel/pail ] || [ ! -d /var/www/vendor/laravel/reverb ]; then
    echo "Composer dependencies still incomplete, installing..."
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

exec php artisan reverb:start --host=0.0.0.0 --port=8081
