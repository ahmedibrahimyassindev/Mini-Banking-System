#!/bin/sh
set -e

if [ ! -d vendor ]; then
    composer install --no-interaction --prefer-dist --optimize-autoloader
fi

php artisan config:clear
php artisan migrate --force
php artisan l5-swagger:generate

php artisan serve --host=0.0.0.0 --port=8000
