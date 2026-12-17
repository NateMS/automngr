#!/bin/sh
# Every start of the production image: Laravel's directories on the storage
# volume, the database migrated, and the configuration, routes and views
# cached from the settings the container was given. Then the server.
set -eu

cd /var/www/html

mkdir -p storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs

php artisan migrate --force --no-interaction
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

exec "$@"
