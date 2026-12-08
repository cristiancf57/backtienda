#!/usr/bin/env bash
set -euo pipefail

# Allow overriding the container command (cron jobs, artisan commands, ...).
# The default Apache command still runs the full deploy routine below.
if [ "$#" -gt 0 ] && [ "$1" != "apache2-foreground" ]; then
    exec "$@"
fi

# Render exposes the public URL of the service in RENDER_EXTERNAL_URL.
if [ -z "${APP_URL:-}" ] && [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
    export APP_URL="${RENDER_EXTERNAL_URL}"
fi

echo "Caching configuration, routes and views..."
php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# On redeploys the symlink is recreated; ignore failures when it already exists.
php artisan storage:link || true

echo "Running migrations..."
attempt=1
until php artisan migrate --force; do
    if [ "$attempt" -ge 10 ]; then
        echo "No se pudo conectar a la base de datos, abortando." >&2
        exit 1
    fi

    echo "Base de datos no disponible, reintento ${attempt}/10 en 3s..."
    attempt=$((attempt + 1))
    sleep 3
done

echo "=== DB CONFIGURATION AFTER CACHE ==="
php artisan tinker --execute 'echo config("database.connections.pgsql.host")'
php artisan tinker --execute 'print_r(config("database.connections.pgsql"))' 2>/dev/null | head -10
echo "======================================="

exec apache2-foreground
