# syntax=docker/dockerfile:1

# Extensiones comunes a desarrollo y producción (una sola lista que mantener).
ARG PHP_EXTENSIONS="pdo_pgsql pgsql intl zip bcmath pcntl opcache redis"

# ===========================================================================
# php-ext: PHP 8.4 FPM (Alpine) + extensiones. Base de todas las etapas.
# El instalador se usa y se elimina en la misma capa.
# ===========================================================================
FROM php:8.4-fpm-alpine AS php-ext

ARG PHP_EXTENSIONS
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions ${PHP_EXTENSIONS} \
    && rm /usr/local/bin/install-php-extensions

WORKDIR /var/www/html

# ===========================================================================
# DESARROLLO (compose.dev.yaml): código montado como volumen, recarga sin reconstruir
# ===========================================================================
FROM php-ext AS dev

ARG UID=1000
ARG GID=1000

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN addgroup -g ${GID} app \
    && adduser -D -u ${UID} -G app app \
    && mkdir -p /var/www/html/vendor \
    && chown -R app:app /var/www/html

COPY docker/php/dev.ini /usr/local/etc/php/conf.d/zz-dev.ini
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/entrypoint

USER app

ENV PHP_CLI_SERVER_WORKERS=4

EXPOSE 8000

ENTRYPOINT ["entrypoint"]
# --no-reload permite usar PHP_CLI_SERVER_WORKERS; cambios en .env requieren reiniciar el contenedor.
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--no-reload"]

# ===========================================================================
# PRODUCCIÓN (compose.yaml): builder + runtime mínimo sin root
# ===========================================================================

# --- builder: dependencias de producción (Composer no pasa a runtime) ----------
FROM php-ext AS builder

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Capa cacheable: solo se reinstala si cambian composer.json/lock.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

COPY . .
# Con scripts: package:discover genera el manifiesto de paquetes sin dependencias de desarrollo.
RUN composer dump-autoload --no-dev --optimize --no-interaction

# --- runtime: PHP-FPM con código + vendor, usuario sin privilegios -------------
# HTTP lo atiende el gateway (Nginx) y entrega PHP por FastCGI a este contenedor (puerto 9000).
FROM php-ext AS runtime

ARG APP_UID=10001
ARG APP_GID=10001

ENV APP_ENV=production

# fcgi: cliente FastCGI mínimo para el healthcheck de /up sin servidor HTTP.
RUN apk add --no-cache fcgi \
    && addgroup -S -g ${APP_GID} appuser \
    && adduser -S -D -H -u ${APP_UID} -G appuser appuser \
    # Sin root, FPM ignora user/group del pool: se quitan para no generar avisos.
    && sed -i -e '/^user = /d' -e '/^group = /d' /usr/local/etc/php-fpm.d/www.conf

COPY docker/php/prod.ini /usr/local/etc/php/conf.d/zz-prod.ini
COPY docker/php/fpm-pool.conf /usr/local/etc/php-fpm.d/zz-app.conf

# El código pertenece a root y appuser solo lo lee; escribe únicamente en storage/ y bootstrap/cache/.
COPY --from=builder /var/www/html /var/www/html
RUN mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/logs bootstrap/cache \
    && chown -R appuser:appuser storage bootstrap/cache \
    && chmod -R u+rwX,go-rwx storage bootstrap/cache

COPY --chmod=755 docker/entrypoint.prod.sh /usr/local/bin/entrypoint
COPY --chmod=755 docker/healthcheck.sh /usr/local/bin/healthcheck

USER appuser

EXPOSE 9000

ENTRYPOINT ["entrypoint"]
CMD ["php-fpm", "--nodaemonize"]
