# Café Exprés

Plataforma multiempresa de pedidos y reservas para cafeterías-restaurantes.

- **Backend:** Laravel 13 (PHP 8.4) + PostgreSQL 17 + Sanctum — `backend/`
- **Frontend:** React 19 + TypeScript 6 + Vite 8 + Tailwind CSS 4 — `frontend/`
- **Entorno:** Docker Compose — `compose.yaml` (despliegue endurecido, por defecto) y
  `compose.dev.yaml` (desarrollo con recarga en caliente)

Documentos: [`especificaciones_fullstack_laravel_react_postgresql.md`](especificaciones_fullstack_laravel_react_postgresql.md) ·
[`PLAN_IMPLEMENTACION.md`](PLAN_IMPLEMENTACION.md)

## Requisitos

- Docker Desktop (o Docker Engine) con Docker Compose v2
- (Opcional, para trabajar sin Docker) PHP 8.4+ con `pdo_pgsql`, Composer 2, Node 22+

## Despliegue endurecido (máquina limpia)

Funciona igual en PowerShell, Git Bash, Linux y macOS.

```bash
# 1. Código y configuración
git clone https://github.com/Ali-Rr26/ProyectoFrameworkUnidad3.git
cd ProyectoFrameworkUnidad3
cp .env.example .env
#    Edite .env y cambie las claves "cambie-esta-clave-*" ANTES del paso 2
#    (PostgreSQL crea el usuario de la aplicación con la clave del primer arranque).

# 2. Construir y levantar (primera vez ~5 min). --wait retorna cuando todo está healthy
docker compose up -d --build --wait

# 3. Base de datos (OBLIGATORIO; las migraciones nunca corren solas):
#    tablas, rol RLS, roles/permisos y Superadmin. Sin esto la API responde 500.
docker compose exec api php artisan migrate --seed --force

# 4. Datos ficticios de demostración: empresas, usuarios por rol y catálogo.
#    Necesarios para la verificación y el flujo E2E de abajo; en un despliegue real se omiten.
docker compose exec api php artisan db:seed --class=EmpresasDemoSeeder --force
docker compose exec api php artisan db:seed --class=CatalogoDemoSeeder --force
```

Abra http://localhost:8080 (puerto `APP_PORT`). Ingrese con `SUPERADMIN_EMAIL` /
`SUPERADMIN_PASSWORD` del `.env`, o con los [usuarios de prueba](#usuarios-de-prueba)
(clave `DEMO_PASSWORD`) si ejecutó el paso 4. Los pasos 3 y 4 se hacen **una sola vez**: los
datos quedan en el volumen `db_data` y sobreviven a `down`/`up`. Solo se repiten tras
`docker compose down -v`, que deja la base vacía.

| Operación | Comando |
|---|---|
| Actualizar a una versión nueva | `git pull`, `docker compose up -d --build --wait` y `docker compose exec api php artisan migrate --force` |
| Detener (conserva los datos) | `docker compose down` |
| Ver logs | `docker compose logs -f api worker` |
| Borrar todo, datos incluidos | `docker compose down -v` (después repita los pasos 2 a 4) |

**En un servidor con dominio propio:**
- Ajuste `APP_URL`, `FRONTEND_URL` y `SANCTUM_STATEFUL_DOMAINS` al dominio.
- Ponga delante un proxy con HTTPS y use `SESSION_SECURE_COOKIE=true`.
- Defina `APP_KEY` con `docker compose run --rm api php artisan key:generate --show`. Si queda vacía, la API genera una y la guarda en el volumen `app_storage` (avisa en el log).

### Red y puertos

```mermaid
flowchart LR
    U[Navegador / curl] -- "host:8080 (único puerto publicado)" --> G
    subgraph cafeterias["red bridge «cafeterias» (interna)"]
        G[gateway<br/>Nginx no-root :8080<br/>SPA + FastCGI]
        A[api<br/>PHP-FPM :9000]
        W[worker<br/>queue:work]
        S[scheduler<br/>schedule:work]
        D[(db<br/>PostgreSQL :5432)]
        R[(redis<br/>:6379 con clave)]
        G -- "/api, /sanctum, /up" --> A
        A --> D & R
        W --> D & R
        S --> D & R
    end
```

| Servicio | Imagen | Usuario | Puerto | Healthcheck | Volumen |
|---|---|---|---|---|---|
| `gateway` | `nginx-unprivileged` + `dist/` | `nginx` (101) | **8080 publicado** | `wget /` | — |
| `api` | `cafeterias/api` (multi-stage, PHP-FPM) | `appuser` (10001) | 9000 interno | FastCGI `/up` | `app_storage` |
| `worker` / `scheduler` | misma imagen que `api` | `appuser` (10001) | — | — | `app_storage` |
| `db` | `postgres:17-alpine` + script de usuario | `postgres` | 5432 interno | `pg_isready` | `db_data` |
| `redis` | `redis:8-alpine` (`requirepass`, AOF) | `redis` | 6379 interno | `redis-cli ping` | `redis_data` |

Endurecimiento: sin montajes de código; secretos solo en `.env` (no versionado); `cap_drop: ALL`
y `no-new-privileges` en los contenedores de la aplicación; `restart: unless-stopped`; arranque
ordenado con `depends_on: condition: service_healthy`; la aplicación entra a PostgreSQL con un
usuario sin superusuario y las peticiones HTTP con el rol RLS `DB_RLS_ROLE`; la imagen final no
trae Composer, dependencias de desarrollo ni pruebas (`.dockerignore`).

### Verificación (comando → resultado esperado)

| # | Qué se prueba | Comando | Resultado esperado |
|---|---|---|---|
| 1 | Sintaxis del compose | `docker compose config -q` | Sin salida (código 0) |
| 2 | Estado y salud | `docker compose ps` | `api`, `db`, `gateway`, `redis` en `(healthy)`; `worker` y `scheduler` en `Up` |
| 3 | Único puerto publicado | `docker compose ps --format "{{.Service}} {{.Ports}}"` | Solo `gateway` tiene `->` (`0.0.0.0:8080->8080/tcp`, más su par IPv6); `db 5432/tcp`, `redis 6379/tcp` y `api`/`worker`/`scheduler 9000/tcp` son internos |
| 4 | BD no expuesta | `docker port cafeterias-prod-db-1` y `docker port cafeterias-prod-redis-1` | Sin salida |
| 5 | No root (API) | `docker compose exec api id` | `uid=10001(appuser) gid=10001(appuser)` |
| 6 | No root (Worker) | `docker compose exec worker whoami` | `appuser` |
| 7 | Sin herramientas de desarrollo | `docker compose exec api sh -c "command -v composer \|\| echo sin-composer"` | `sin-composer` |
| 8 | Healthcheck de la API | `curl -i http://localhost:8080/up` | `HTTP/1.1 200 OK` |
| 9 | PostgreSQL listo | `docker compose exec db sh -c 'pg_isready -h 127.0.0.1 -U "$APP_DB_USER" -d "$APP_DB_NAME"'` | `127.0.0.1:5432 - accepting connections` |
| 10 | Redis con clave | `docker compose exec redis redis-cli ping` / `docker compose exec redis sh -c "redis-cli --no-auth-warning -a x ping"` | `PONG` / `AUTH failed: WRONGPASS …` (clave errónea rechazada) |
| 11 | Usuario de BD sin privilegios | `docker compose exec db psql -U postgres -Atc "select rolname, rolsuper, rolbypassrls from pg_roles where rolname like 'cafeterias%'"` | `cafeterias\|f\|f` y `cafeterias_app\|f\|f` |
| 12 | DNS interno | `docker compose exec api php artisan migrate:status` | Lista de migraciones en `Ran` (la API llega a `db` por nombre) |
| 13 | Flujo E2E | Ver «Flujo extremo a extremo» | `POST` → 201 con `codigo`; `PUT` → 200 con `estado: confirmado` |
| 14 | Cola en Redis | `docker compose logs worker \| grep DONE` | `GenerarComprobantePedido … DONE` y `EstadoPedidoNotification … DONE` |
| 15 | Reinicio ante caída | `docker compose exec api kill -TERM 1`, esperar 40 s, `docker compose ps api` y `docker inspect cafeterias-prod-api-1 --format "{{.RestartCount}}"` | `Up … (healthy)` y `1` |
| 16 | Persistencia | `docker compose down && docker compose up -d --wait` y repetir `GET /api/cliente/pedidos` (o consultar `pedidos` con psql) | El pedido creado sigue existiendo con su estado |
| 17 | Tamaño de imagen | `docker image ls "cafeterias/*"` | `cafeterias/api` ≈ 260 MB (antes 293 MB); `cafeterias/gateway` ≈ 83 MB; `cafeterias/db` ≈ 440 MB (imagen oficial de PostgreSQL + script) |
| 18 | Consumo | `docker compose stats --no-stream` | `api`/`worker`/`scheduler` ≈ 35 MiB; `db` ≈ 20 MiB; `redis` ≈ 6 MiB |

En PowerShell, en la fila 7 quite la barra invertida antes de `||`.

> PostgreSQL crea el usuario de la aplicación **solo la primera vez** (volumen vacío). Si cambia
> `DB_PASSWORD` después, la API dará `password authentication failed`: en una instalación
> nueva, `docker compose down -v` y volver a levantar; con datos, cambie la clave con
> `ALTER ROLE` desde `docker compose exec db psql -U postgres`.
>
> Si en el equipo hay un PostgreSQL nativo, `localhost:5432` responde aunque el contenedor no
> esté publicado: la evidencia válida es `docker compose ps` / `docker port`.

### Flujo extremo a extremo (curl)

Requiere los pasos 3 y 4 del despliegue: usa la empresa `cafe-aroma` y sus usuarios de prueba.

```bash
H='-H Accept:application/json -H Content-Type:application/json'
B=http://localhost:8080/api
# 1. Tokens (Bearer) del cliente y del operador
curl -s $H -X POST $B/auth/tokens -d '{"email":"ana.cliente@correo.test","password":"Cafeteria2026","dispositivo":"curl"}'
curl -s $H -X POST $B/auth/tokens -d '{"email":"operador@cafe-aroma.test","password":"Cafeteria2026","dispositivo":"curl"}'
# 2. UUID de un producto
curl -s $H $B/public/empresas/cafe-aroma/productos
# 3. Crear pedido (201) — la cola Redis genera el comprobante PDF
curl -s $H -H "Authorization: Bearer <token-cliente>" -H "Idempotency-Key: $(uuidgen)" \
  -X POST $B/cliente/empresas/cafe-aroma/pedidos \
  -d '{"items":[{"producto":"<uuid-producto>","cantidad":1}],"tipo_entrega":"retiro","metodo_pago":"efectivo"}'
# 4. Cambiar estado (200) — la cola Redis envía la notificación
curl -s $H -H "Authorization: Bearer <token-operador>" -X PUT $B/app/pedidos/<uuid-pedido>/estado -d '{"estado":"confirmado"}'
# 5. Evidencia de la cola
docker compose logs worker | grep DONE
```

## Desarrollo local (compose.dev.yaml)

Agregue `COMPOSE_FILE=compose.dev.yaml` a su `.env` (o use `docker compose -f compose.dev.yaml …`)
para que los comandos de esta sección apunten al entorno de desarrollo.

```bash
cp .env.example .env          # descomente COMPOSE_FILE y cambie DB_PASSWORD
docker compose up -d --build  # la primera vez instala dependencias (1–3 min)
docker compose exec backend php artisan migrate --seed   # tablas, roles, Superadmin y datos de demostración
```

| Servicio | URL |
|---|---|
| Frontend | http://localhost:5173 |
| API | http://localhost:8000/api/health |
| Correos (Mailpit) | http://localhost:8025 |
| PostgreSQL | `localhost:5433` (usuario y clave del `.env`) |

`backend/.env` se crea automáticamente desde `backend/.env.example` y genera su `APP_KEY` en el primer arranque.
Ahí se definen `SUPERADMIN_EMAIL`, `SUPERADMIN_PASSWORD` y `DEMO_PASSWORD` (cámbielos antes de sembrar).
Reiniciar la base local: `docker compose exec backend php artisan migrate:fresh --seed`.

### Usuarios de prueba

Datos ficticios creados por los seeders (en desarrollo con `migrate --seed`; en el despliegue
endurecido, con el paso 4). Contraseña: `DEMO_PASSWORD`
(por defecto `Cafeteria2026`); Superadmin: `SUPERADMIN_PASSWORD` (en el despliegue endurecido, la
del `.env` raíz; en desarrollo, la de `backend/.env`, por defecto `Superadmin2026`).

| Rol | Café Aroma (`cafe-aroma`) | La Esquina del Té (`esquina-del-te`) |
|---|---|---|
| Administrador | `admin@cafe-aroma.test` | `admin@esquina-del-te.test` |
| Supervisor | `supervisor@cafe-aroma.test` | `supervisor@esquina-del-te.test` |
| Operador | `operador@cafe-aroma.test` | `operador@esquina-del-te.test` |
| Repartidor | `repartidor@cafe-aroma.test` | `repartidor@esquina-del-te.test` |
| Cliente (global) | `ana.cliente@correo.test`, `luis.cliente@correo.test` | (los mismos) |
| Superadmin (plataforma) | `superadmin@cafeterias.test` | — |

Cada empresa de demostración trae 3 categorías con productos (algunos con stock) y 7 mesas,
y entrega a domicilio activa: zonas «Centro» ($1.50) y «Norte» ($2.50), pedido mínimo $5 y
envío gratis desde $25.

Row-Level Security: las peticiones HTTP usan el rol `DB_RLS_ROLE` (por defecto `cafeterias_app`,
lo crea la migración si el usuario puede crear roles; en producción, el DBA). Tras cambiar
variables de entorno: `docker compose up -d`.

Al actualizar una base existente con roles nuevos (p. ej. Repartidor):
`docker compose exec backend php artisan db:seed --class=RolesYPermisosSeeder` (idempotente).

### Pagos de prueba (pasarela simulada)

Ningún cobro es real y la tarjeta nunca se guarda (solo sus últimos 4 dígitos). Cualquier
número de 13 a 19 dígitos, CVV de 3–4 dígitos y vencimiento futuro (`MM/AA`):

| Tarjeta termina en | Resultado |
|---|---|
| `0000` | Rechazada: fondos insuficientes |
| `0002` | Rechazada por el banco emisor |
| Cualquier otro final (p. ej. `4111 1111 1111 1111`) | Aprobada |

Crear pedidos y pagar con tarjeta exige la cabecera `Idempotency-Key` (UUID). Los pedidos
pendientes sin pago se cancelan solos tras 30 minutos (`minutos_sin_pago`) y al cierre,
mediante el servicio `scheduler`.

### Qué ve cada rol (http://localhost:8080 endurecido · http://localhost:5173 desarrollo)

El menú se arma con los permisos que devuelve `GET /api/auth/me`; la seguridad real está en la API.

| Rol | Al ingresar | Menú |
|---|---|---|
| Visitante | Cafeterías | Catálogo, Ingresar, Crear cuenta (puede llenar el carrito; confirmar exige sesión) |
| Cliente | Cafeterías | Menú lateral: Cafeterías, Carrito, Mis pedidos (pago, seguimiento, PDF), Mis reservas, Reservar mesa |
| Repartidor | Pedidos | Solo los pedidos a domicilio asignados: Enviar / Entregado |
| Operador | Pedidos | Tablero de pedidos, Pagos por verificar, Reservas del día (check-in) |
| Supervisor | Pedidos | Lo del Operador + Excepciones, Disponibilidad, Resumen del día, Auditoría de operaciones |
| Administrador | Pedidos | Todo lo anterior + Catálogo (con imágenes), Mesas, Personal, Horario y cierres, Configuración y zonas de envío, Reportes con CSV, Auditoría completa |
| Superadmin | Empresas | Empresas (alta, suspender), Usuarios (alta con rol y empresa, activar/desactivar), Métricas globales con CSV, Auditoría global |

## Servicios (desarrollo)

| Servicio | Función |
|---|---|
| `db` | PostgreSQL. Datos en el volumen `db_data`. Crea también `<DB_DATABASE>_test` para las pruebas |
| `backend` | API Laravel (`php artisan serve`), instala dependencias de Composer al arrancar |
| `queue` | Procesa la cola (correos) |
| `scheduler` | Tareas programadas |
| `frontend` | Vite con recarga en caliente; hace de proxy de `/api` y `/sanctum` hacia el backend |
| `mailpit` | Captura los correos enviados en local |

## Comandos

| Acción | Comando |
|---|---|
| Levantar todo | `docker compose up -d` |
| Levantar solo el backend (con su base de datos) | `docker compose up -d backend` |
| Levantar backend con colas y correo | `docker compose up -d backend queue scheduler mailpit` |
| Levantar solo el frontend | `docker compose up -d frontend` |
| Reconstruir todo | `docker compose up -d --build` |
| Reconstruir solo el backend (y sus workers) | `docker compose up -d --build backend queue scheduler` |
| Reconstruir solo el frontend | `docker compose up -d --build frontend` |
| Reconstruir sin caché | `docker compose build --no-cache <servicio>` |
| Estado | `docker compose ps` |
| Logs | `docker compose logs -f <servicio>` |
| Detener un servicio | `docker compose stop <servicio>` |
| Detener todo (conserva datos) | `docker compose down` |
| Migrar | `docker compose exec backend php artisan migrate` |
| Migrar y poblar | `docker compose exec backend php artisan migrate --seed` |

> ⚠️ `docker compose down -v` **borra la base de datos** y los volúmenes de dependencias. Úsalo solo si quieres empezar desde cero.

Las migraciones **nunca** se ejecutan solas al arrancar.

## Calidad y pruebas

```bash
# Backend (las pruebas usan la base cafeterias_test, nunca la de desarrollo)
docker compose exec backend php artisan test
docker compose exec backend composer lint      # Pint (estilo)
docker compose exec backend composer analyse   # Larastan (análisis estático)

# Frontend
docker compose exec frontend npm test
docker compose exec frontend npm run lint
docker compose exec frontend npm run typecheck
docker compose exec frontend npm run format:check

# Dependencias sin vulnerabilidades conocidas
docker compose exec backend composer audit
docker compose exec frontend npm audit --audit-level=high
```

Rendimiento: `Model::preventLazyLoading()` fuera de producción convierte cualquier N+1 en
error. Las consultas principales (tablero de pedidos, pagos en revisión, reservas del día,
mis pedidos, reportes y auditoría) se revisaron con `EXPLAIN ANALYZE` y usan índices
compuestos que empiezan por `empresa_id` (o `user_id` para el cliente).

Accesibilidad: en Chrome, DevTools → Lighthouse → «Accessibility» sobre `/`, `/ingresar` y
`/cafeterias/cafe-aroma`, en tema claro y oscuro (objetivo ≥ 90).

## Notas de versiones

- TypeScript está fijado en **6.0**: `typescript-eslint` aún no soporta TypeScript 7.
- El contenedor usa PHP 8.4; `composer.json` fija `config.platform.php = 8.4.0` para que el `composer.lock` sea compatible aunque el equipo local tenga PHP más nuevo.
- En Windows, Vite usa *polling* (`VITE_USE_POLLING=true`) porque los volúmenes de Docker Desktop no emiten eventos de cambio de archivos.
