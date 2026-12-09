#!/usr/bin/env bash
set -euo pipefail

# ---------------------------------------------------------------------------
# 1. Permitir sobrescribir el comando del contenedor (cron, artisan, ...).
# ---------------------------------------------------------------------------
if [ "$#" -gt 0 ] && [ "$1" != "apache2-foreground" ]; then
    exec "$@"
fi

# ---------------------------------------------------------------------------
# 2. Puerto: Railway provee $PORT; Render no lo establece (usa 80 por defecto).
#    Reconfiguramos la directiva Listen de Apache si $PORT viene definido.
# ---------------------------------------------------------------------------
if [ -n "${PORT:-}" ] && [ "$PORT" != "80" ]; then
    echo "Reconfigurando Apache para escuchar en el puerto $PORT (entorno Railway)..."
    # Sustituimos la línea Listen 80 por Listen $PORT en los config de Apache.
    # Los archivos de sitio vienen ya ajustados por el Dockerfile; hacemos un sed global.
    find /etc/apache2 -type f -name '*.conf' -exec sed -i 's/^Listen 80$/Listen "'"$PORT"'"/' {} \;
    # Movemos también el VirtualHost al nuevo puerto para que se sirva el
    # DocumentRoot de Laravel (public/) en lugar del DocumentRoot por defecto.
    find /etc/apache2 -type f -name '*.conf' -exec sed -i 's/<VirtualHost \*:80>/<VirtualHost *:'"$PORT"'>/' {} \;
    # También actualizar httpd.conf si existe
    find /etc/apache2 -type f -name 'httpd.conf' -exec sed -i 's/^Listen 80$/Listen "'"$PORT"'"/' {} \;
fi

# ---------------------------------------------------------------------------
# 3. URL de la aplicación.
#    - Railway: usa $RAILWAY_PUBLIC_DOMAIN o construye la URL desde $PORT.
#    - Render: usa $RENDER_EXTERNAL_URL (ya manejado más abajo).
# ---------------------------------------------------------------------------
if [ -n "${RAILWAY_PUBLIC_DOMAIN:-}" ]; then
    export APP_URL="https://${RAILWAY_PUBLIC_DOMAIN}"
    echo "Usando APP_URL de Railway: $APP_URL"
elif [ -z "${APP_URL:-}" ] && [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
    export APP_URL="${RENDER_EXTERNAL_URL}"
    echo "Usando APP_URL de Render: $APP_URL"
elif [ -n "${APP_URL:-}" ]; then
    echo "Usando APP_URL explícita: $APP_URL"
else
    export APP_URL="http://localhost"
    echo "APP_URL sin definir, usando http://localhost"
fi

# ---------------------------------------------------------------------------
# 4. Base de datos: Railway provee DATABASE_URL; Render/otros usan DB_URL.
#    Nos aseguramos de que config/database.php lea la variable correcta.
#    Laravel 13 convierte postgres:// y postgresql:// a pgsql automáticamente.
# ---------------------------------------------------------------------------
# Borramos cache de config paraforzar lectura fresh de las env vars.
php artisan config:clear 2>/dev/null || true

# Si viene DATABASE_URL de Railway, nos asegura que DB_URL también esté set
# para que config/database.php funcione (usa config('database.default') que lee DB_URL).
if [ -n "${DATABASE_URL:-}" ] && [ -z "${DB_URL:-}" ]; then
    echo "DATABASE_URL detectada (Railway). Exportando a DB_URL para compatibilidad..."
    export DB_URL="${DATABASE_URL}"
fi

echo "Caching configuration, routes and views..."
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

exec apache2-foreground