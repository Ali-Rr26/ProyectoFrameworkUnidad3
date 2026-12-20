#!/bin/sh
# Healthcheck de la API: pide GET /up a PHP-FPM por FastCGI (sin servidor HTTP en el contenedor).
# Sano si FPM responde y Laravel no devuelve error 4xx/5xx.
set -eu

respuesta=$(
    SCRIPT_NAME=/index.php \
    SCRIPT_FILENAME=/var/www/html/public/index.php \
    REQUEST_METHOD=GET REQUEST_URI=/up QUERY_STRING= \
    SERVER_NAME=localhost SERVER_PORT=9000 \
    cgi-fcgi -bind -connect 127.0.0.1:9000
) || exit 1

echo "$respuesta" | grep -qE '^Status: [45]' && exit 1
echo "$respuesta" | grep -qi '^Content-Type:'
