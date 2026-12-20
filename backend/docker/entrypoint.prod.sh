#!/bin/sh
# Entrypoint de producción para api (PHP-FPM), worker y scheduler (misma imagen, distinto CMD).
# No instala dependencias ni ejecuta migraciones (especificación §10.3): la imagen ya trae todo.
set -eu

log() { echo "[entrypoint] $*" >&2; }

# 1. Escritura solo donde Laravel la necesita; si falla (volumen creado con otro dueño), se avisa claro.
for dir in storage/app storage/framework/cache storage/framework/sessions storage/framework/views \
    storage/logs bootstrap/cache; do
    if [ ! -w "$dir" ]; then
        log "ERROR: $dir no es escribible por $(id -un) (UID $(id -u)). Revise el dueño del volumen."
        exit 1
    fi
done

# 2. APP_KEY: en producción se define en .env. Si falta, se genera UNA vez y se guarda en el
#    volumen compartido (storage/app) para que api, worker y scheduler usen la misma.
if [ -z "${APP_KEY:-}" ]; then
    archivo=storage/app/.app_key
    if [ ! -s "$archivo" ]; then
        tmp=$(mktemp storage/app/.app_key.XXXXXX)
        php -r 'echo "base64:", base64_encode(random_bytes(32));' > "$tmp"
        chmod 600 "$tmp"
        # ln es atómico: si otro contenedor ganó la carrera, se conserva su clave.
        ln "$tmp" "$archivo" 2>/dev/null || true
        rm -f "$tmp"
        log "ADVERTENCIA: APP_KEY vacía; se generó una y se guardó en el volumen. En producción defínala en .env."
    fi
    APP_KEY=$(cat "$archivo")
    export APP_KEY
fi

# 3. Cachés de configuración, rutas, eventos y vistas (lecturas más rápidas en cada petición).
php artisan optimize --no-interaction >/dev/null
log "listo como $(id -un) (UID $(id -u)): $*"

exec "$@"
