#!/bin/sh
# Prepares Laravel when the backend container starts the web server.
# Other commands (e.g. `php artisan key:generate --show`) run directly.
set -e

if [ "$1" = "apache2-foreground" ]; then
    if [ -z "$APP_KEY" ]; then
        echo "ERROR: APP_KEY is empty. Generate one with:" >&2
        echo "  docker compose --env-file ../.env run --rm --no-deps backend php artisan key:generate --show" >&2
        echo "and put the value in .env as APP_KEY." >&2
        exit 1
    fi

    # The storage volume may be new and empty: recreate folders
    mkdir -p storage/app/public/articles storage/framework/cache storage/framework/sessions \
        storage/framework/views storage/logs

    # public/storage -> storage/app/public (article images)
    php artisan storage:link --force >/dev/null 2>&1 || true

    # Database is healthy thanks to depends_on in compose
    if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
        php artisan migrate --force
    fi
    
    # Cache config, routes and views; values come from the environment
    php artisan optimize:clear
    php artisan optimize

    # Apache runs as www-data and must be able to write logs and caches
    chown -R www-data:www-data storage bootstrap/cache

fi

# Hand over to the real command (Apache), so it gets the signals from Docker
exec "$@"
