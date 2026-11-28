#!/bin/sh
# Arranque del contenedor: puerto, clave, migraciones, cachés de producción y Apache.
set -e
cd /var/www/html

# 1. Puerto que asigna la plataforma (Railway y Render usan la variable PORT)
PORT="${PORT:-8080}"
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# 2. Clave de la aplicación: en la nube se define como variable; si falta, se crea una temporal
if [ -z "$APP_KEY" ]; then
    APP_KEY="$(php artisan key:generate --show --no-ansi)"
    export APP_KEY
    echo "AVISO: APP_KEY no estaba definida; se creo una temporal. Definela en la plataforma."
fi

# 3. Esperar a MySQL y aplicar migraciones y catálogos (se puede repetir sin duplicar datos)
if [ "${MIGRAR_AL_INICIAR:-true}" = "true" ]; then
    intentos=0
    until php artisan migrate --force --no-interaction; do
        intentos=$((intentos + 1))
        if [ "$intentos" -ge 20 ]; then echo "No se pudo conectar a la base de datos."; exit 1; fi
        echo "Esperando a la base de datos ($intentos/20)..."
        sleep 3
    done
    php artisan db:seed --force --no-interaction
fi

# 4. Cachés de producción
php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
