# syntax=docker/dockerfile:1

# ---------------------------------------------------------------------------
# Base: PHP 8.4 + extensiones necesarias para Laravel y PostgreSQL
# ---------------------------------------------------------------------------
FROM php:8.4-fpm-alpine AS base

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN install-php-extensions pdo_pgsql pgsql intl zip bcmath pcntl opcache

WORKDIR /var/www/html

# ---------------------------------------------------------------------------
# Desarrollo: código montado como volumen, recarga sin reconstruir
# ---------------------------------------------------------------------------
FROM base AS dev

ARG UID=1000
ARG GID=1000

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

# ---------------------------------------------------------------------------
# Producción (etapa futura): dependencias sin dev, OPcache, PHP-FPM
# ---------------------------------------------------------------------------
FROM base AS prod

COPY docker/php/prod.ini /usr/local/etc/php/conf.d/zz-prod.ini

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev \
    && chown -R www-data:www-data storage bootstrap/cache

USER www-data

EXPOSE 9000

CMD ["php-fpm"]
