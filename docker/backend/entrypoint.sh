#!/bin/sh
# Bootstraps the Laravel app on container start so `docker compose up` is the only step needed.
#
# CONTAINER_ROLE=app (default): installs, migrates and seeds, then runs the command (php-fpm).
# CONTAINER_ROLE=worker: waits until the app container finished that work, then runs the command
#                        (queue worker). Only one container ever touches vendor/ and the schema.
set -e

cd /var/www

READY_FLAG=storage/framework/.bootstrapped

if [ "${CONTAINER_ROLE:-app}" = "worker" ]; then
    echo "[entrypoint] Worker waiting for the app container to finish bootstrapping..."
    until [ -f "$READY_FLAG" ]; do sleep 2; done
    exec "$@"
fi

rm -f "$READY_FLAG"

if [ ! -f .env ]; then
    echo "[entrypoint] .env not found, copying from .env.example"
    cp .env.example .env
fi

if [ ! -f vendor/autoload.php ] || [ composer.lock -nt vendor/autoload.php ]; then
    echo "[entrypoint] Installing composer dependencies"
    composer install --no-interaction --prefer-dist --optimize-autoloader
fi

if ! grep -q '^APP_KEY=base64:' .env; then
    echo "[entrypoint] Generating APP_KEY"
    php artisan key:generate --force
fi

if [ ! -f storage/oauth-private.key ] || [ ! -f storage/oauth-public.key ]; then
    echo "[entrypoint] Generating Passport keys"
    php artisan passport:keys --force
fi

echo "[entrypoint] Running migrations"
php artisan migrate --force

echo "[entrypoint] Seeding demo data (idempotent)"
php artisan db:seed --force

chown -R www-data:www-data storage bootstrap/cache
chmod 600 storage/oauth-private.key storage/oauth-public.key
chown www-data:www-data storage/oauth-private.key storage/oauth-public.key

touch "$READY_FLAG"

exec "$@"
