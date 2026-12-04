#!/bin/sh
# Entrypoint de desarrollo para backend, queue y scheduler.
# Solo el contenedor con BOOTSTRAP=true instala dependencias y prepara .env,
# para evitar que varios contenedores ejecuten composer a la vez.
set -e

if [ "${BOOTSTRAP:-false}" = "true" ]; then
    if [ ! -f .env ]; then
        echo "[entrypoint] .env no existe: copiando .env.example"
        cp .env.example .env
    fi

    echo "[entrypoint] composer install"
    composer install --no-interaction --prefer-dist

    if ! grep -q "^APP_KEY=base64:" .env; then
        echo "[entrypoint] generando APP_KEY"
        php artisan key:generate --force
    fi

    php artisan config:clear >/dev/null
else
    # queue y scheduler esperan a que el backend haya instalado vendor/
    until [ -f vendor/autoload.php ]; do
        echo "[entrypoint] esperando vendor/autoload.php..."
        sleep 2
    done
fi

# Nunca se ejecutan migraciones automáticamente (ver especificación 10.3).
exec "$@"
