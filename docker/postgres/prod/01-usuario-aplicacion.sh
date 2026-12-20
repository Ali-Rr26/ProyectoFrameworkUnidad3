#!/bin/sh
# Solo corre la primera vez que se crea el volumen de datos (imagen oficial de PostgreSQL).
# Mínimo privilegio: el superusuario (POSTGRES_USER) queda solo para administrar la base;
# la aplicación usa APP_DB_USER, dueño de su base, SIN superusuario y con CREATEROLE
# (en PostgreSQL 16+ solo administra los roles que él mismo crea: el rol de RLS).
set -eu

psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" \
    -v usuario="$APP_DB_USER" -v clave="$APP_DB_PASSWORD" -v base="$APP_DB_NAME" <<'SQL'
CREATE ROLE :"usuario" LOGIN PASSWORD :'clave'
    NOSUPERUSER NOCREATEDB CREATEROLE NOBYPASSRLS NOREPLICATION;
CREATE DATABASE :"base" OWNER :"usuario";
REVOKE ALL ON DATABASE :"base" FROM PUBLIC;
\connect :"base"
-- Extensión que usan las reservas (EXCLUDE con gist); se crea como superusuario.
CREATE EXTENSION IF NOT EXISTS btree_gist;
SQL
