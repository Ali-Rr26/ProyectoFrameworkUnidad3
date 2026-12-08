# Café Exprés

Plataforma multiempresa de pedidos y reservas para cafeterías-restaurantes.

- **Backend:** Laravel 13 (PHP 8.4) + PostgreSQL 17 + Sanctum — `backend/`
- **Frontend:** React 19 + TypeScript 6 + Vite 8 + Tailwind CSS 4 — `frontend/`
- **Entorno:** Docker Compose (solo local)

Documentos: [`especificaciones_fullstack_laravel_react_postgresql.md`](especificaciones_fullstack_laravel_react_postgresql.md) ·
[`PLAN_IMPLEMENTACION.md`](PLAN_IMPLEMENTACION.md)

## Requisitos

- Docker Desktop con Docker Compose v2
- (Opcional, para trabajar sin Docker) PHP 8.4+ con `pdo_pgsql`, Composer 2, Node 22+

## Primera instalación

```bash
cp .env.example .env          # y cambie DB_PASSWORD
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

Datos ficticios creados por los seeders (solo fuera de producción). Contraseña: `DEMO_PASSWORD`
(por defecto `Cafeteria2026`); Superadmin: `SUPERADMIN_PASSWORD` (por defecto `Superadmin2026`).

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

### Qué ve cada rol (http://localhost:5173)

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

## Servicios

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
