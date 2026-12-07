#!/bin/sh
# Prepares Laravel when the backend container starts the web server.
# Other commands (e.g. `php artisan key:generate --show`) run directly.
set -e

# The project's .env, mounted from the host by compose (see compose.yaml)
HOST_ENV_FILE=/run/host.env

if [ "$1" = "apache2-foreground" ]; then
    if [ -z "$APP_KEY" ]; then
        # No key yet: generate one, the same way `php artisan key:generate` does
        APP_KEY=$(php -r 'echo "base64:", base64_encode(random_bytes(32));')
        export APP_KEY

        if [ -w "$HOST_ENV_FILE" ]; then
            # Write it into the host's .env, so compose passes it in from now on.
            # PHP rewrites the file in place: sed -i would fail on a mounted file.
            php -r '
                [$file, $key] = [$argv[1], $argv[2]];
                $env = file_get_contents($file);
                $line = "APP_KEY=\"$key\"";
                $new = preg_replace("/^APP_KEY=[^\r\n]*/m", $line, $env, 1, $found);
                if (!$found) {
                    $new = rtrim($env, "\r\n") . PHP_EOL . $line . PHP_EOL;
                }
                file_put_contents($file, $new);
            ' "$HOST_ENV_FILE" "$APP_KEY"
            echo "Generated APP_KEY and saved it in .env"
        else
            echo "ERROR: APP_KEY is empty and .env is not mounted, so a new key" >&2
            echo "cannot be saved. Mount it in compose.yaml or set APP_KEY in .env." >&2
            exit 1
        fi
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
