#!/bin/sh
# Container start-up: prepare storage, apply pending migrations, build the
# caches (they bake in the environment, so not at image build time), then hand
# over to supervisord.
set -e

mkdir -p storage/app/public storage/app/private storage/framework/cache/data \
    storage/framework/sessions storage/framework/views storage/logs
chown -R www-data:www-data storage bootstrap/cache
php artisan storage:link --force >/dev/null 2>&1 || true

# Migrations are additive; destructive commands are prohibited in production.
php artisan migrate --force

php artisan optimize:clear >/dev/null 2>&1 || true
php artisan optimize
chown -R www-data:www-data storage bootstrap/cache

exec /usr/bin/supervisord -c /etc/supervisord.conf
