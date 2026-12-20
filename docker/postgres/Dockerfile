# syntax=docker/dockerfile:1
# PostgreSQL de producción: el script de inicio va dentro de la imagen (sin bind mounts).
FROM postgres:17-alpine
COPY --chmod=755 prod/01-usuario-aplicacion.sh /docker-entrypoint-initdb.d/
