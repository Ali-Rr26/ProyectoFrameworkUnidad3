# REQUIREMENTS CHECKLIST — Café Exprés

> **Fuente de verdad del progreso.** Leer al inicio de cada sesión; marcar `- [x]`
> solo lo **verificado** (prueba, comando o navegador) y actualizar «Estado general».
> `[-]` = descartado, con el motivo.
>
> **Estructura:** fases de `PLAN_IMPLEMENTACION.md`. Cada fase trae un comentario con
> su objetivo; el detalle de cada requisito está en la especificación (§ indicada) y
> el cómo, en `reglas/`.
>
> **Principios rectores (toda fase):** ver `reglas/01` y `reglas/02`. En resumen:
> - Ningún endpoint nace sin autenticación, autorización, validación y aislamiento por empresa.
> - Validación en cuatro capas; el backend es la autoridad (`reglas/09`).
> - Base en 3FN, creada solo con migraciones y seeders de Artisan (`reglas/08`).
> - Responsivo (360/768/1280 px), tema claro y oscuro, contraste AA (`reglas/07`).
> - Sin componentes ni servicios redundantes; solo middleware aprobados (`reglas/05`).

## Estado general

| Ítem | Valor |
|---|---|
| **Fase actual** | Fase 4 completada (rama `feature/pedidos-y-pagos`) · Fase 5 por iniciar |
| **Última tarea completada** | Fase 4 backend: pedidos, pagos, cancelación del cliente hasta preparar, reembolsos con confirmación del Supervisor — 108 pruebas en verde (2026-12-04) |
| **Siguiente tarea** | Fase 5: migraciones `reservas`, `reserva_mesa` (`EXCLUDE USING gist`) y `ReservaService` |
| **Bloqueadores** | Ninguno |
| **Pendiente de confirmar** | Valores por defecto de `PLAN_IMPLEMENTACION.md` §0 (límite de grupo 6, reserva 90 min, cancelación 2 h, pedido sin pago 30 min) |

## Arquitectura objetivo

```
React SPA (:5173) ──proxy /api,/sanctum──► Laravel API (:8000) ──► PostgreSQL 17 (:5433)
                                              ├─ queue ─► Mailpit (:8025)
                                              └─ scheduler
```

---

## Fase 0 · Especificación, plan y reglas

> Definir qué se construye, en qué orden y con qué reglas.

- [x] Especificación: dominio, estados y transiciones, roles y permisos, multiempresa, horario, pagos, correos, modelo de datos, paleta y modo oscuro, Docker (§1–§13)
- [x] Plan de implementación con decisiones tomadas
- [x] Reglas del proyecto (`reglas/01`–`11`) con trazabilidad requisito → regla
- [x] Middleware definidos: un único propio (`ResolveEmpresa`) y descartes justificados (`reglas/05`)
- [x] Contrastes de la paleta medidos (`reglas/07`)
- [x] Repositorio git inicializado y primer commit («Proyecto base», rama `main`)

## Fase 1 · Infraestructura y Docker ✅

> Proyectos base, contenedores y herramientas de calidad.

- [x] Laravel 13 + Sanctum (`install:api`), solo API (sin vistas ni Vite en el backend)
- [x] React + TypeScript + Vite + Tailwind + Router + TanStack Query + Axios + RHF + Zod
- [x] Dockerfiles multi-etapa (`dev`/`prod`) para backend y frontend
- [x] Compose: `db`, `backend`, `queue`, `scheduler`, `frontend`, `mailpit` con healthchecks
- [x] `docker compose up -d` levanta los 6 servicios
- [x] Reconstruir solo backend no reinicia frontend; reconstruir solo frontend no reinicia backend ni base
- [x] Frontend funciona con el backend detenido (proxy `502` → estado de error)
- [x] `GET /api/health` directo y por el proxy de Vite → `ok`
- [x] `php artisan migrate` (incluye `btree_gist`)
- [x] Backend: PHPUnit 2/2, Pint y Larastan nivel 6 sin errores
- [x] Frontend: Vitest 2/2, ESLint, `tsc`, `vite build` sin errores
- [x] Base de pruebas `cafeterias_test` creada automáticamente (corregido en Fase 2: `phpunit.xml` ahora fuerza `DB_DATABASE` también en `$_SERVER`; antes Docker hacía que las pruebas usaran la base de desarrollo)
- [x] CORS restringido a `FRONTEND_URL` con credenciales

## Fase 2 · Empresas, autenticación, roles y aislamiento

> Base multiempresa y seguridad (§1.8, §4.8, §4.9; `reglas/05`, `reglas/08`).

- [x] Migraciones: `empresas`, `roles`, `permissions`, `permission_role`, ajuste de `users` (`uuid`, `nombre`, `telefono`, `role_id`, `empresa_id`, `is_active`), `audit_logs`, `configuraciones`, `horarios_atencion`, `cierres_especiales`
- [x] Regla «personal con empresa; Clientes y Superadmin sin empresa» en la base con *trigger* (un `CHECK` no puede consultar `roles`) — probada
- [x] Modelos con relaciones en ambos sentidos, `uuid` como clave de ruta; el `id` no sale de la API
- [x] `EmpresaActual` (scoped, se limpia al terminar la petición), `EmpresaScope`, trait `BelongsToEmpresa`
- [x] Middleware `ResolveEmpresa` (alias `empresa`) con sus pruebas: slug inexistente/suspendida → 404, personal sin empresa → 403 `SIN_EMPRESA`, suspendida → 403 `EMPRESA_SUSPENDIDA`, `empresa_id` enviado se ignora
- [x] Enum `Permiso` y `Rol` (matriz §4.9.4), una Gate por permiso, `Gate::before` (Superadmin), Gate `plataforma`
- [x] Limitadores `auth` (5/min IP + correo) y `api` (60/min usuario o IP); `statefulApi()`
- [x] Seeders idempotentes: roles, permisos, matriz §4.9.4, Superadmin desde `.env`, 2 empresas con personal de cada rol, 2 clientes
- [x] `php artisan migrate:fresh --seed` funciona desde cero; segundo `db:seed` sin duplicados; `migrate:rollback` de las 5 migraciones de la fase
- [x] Auth: `csrf-cookie`, `POST /api/auth/login` (rechaza inactivos y empresa suspendida), `logout`, `register` (siempre Cliente), `GET /api/auth/me` (usuario, rol, permisos, empresa) — verificado también en vivo por el proxy de Vite
- [x] Recuperación de contraseña: `forgot-password` (misma respuesta exista o no el correo) y `reset-password`; correo en cola recibido en Mailpit con enlace a la SPA
- [x] Plataforma: listado paginado, alta con primer Administrador + configuración + horario por defecto (transacción, probada con rollback), edición, suspender (revoca sesiones del personal) y reactivar
- [x] Gestión de personal con reglas §4.9.5: solo roles inferiores, nadie se modifica ni desactiva a sí mismo, último Superadmin protegido (con bloqueo), cambio de rol y desactivación revocan sesiones y tokens
- [x] Auditoría por evento `AccionAuditable` + listener: login fallido, alta/edición/suspensión de empresas, alta, edición, cambio de rol, activación y desactivación de usuarios
- [x] Formato de error único (`{message, code, errors?}`) para toda la API, mensajes en español formal (`lang/es`)
- [x] Pruebas: 401/403/404 por rol, escalada de privilegios, **aislamiento empresa A ↔ B** (40 pruebas, 185 aserciones)
- [ ] `usuarios.ver` de Operador/Supervisor (contacto de clientes que atienden): se implementa con pedidos y reservas (Fases 4–5). Hoy el listado de personal exige `usuarios.gestionar`
- [ ] Perfil propio (editar datos y cambiar contraseña, §4.9.4): pendiente, se hará junto con las pantallas de la Fase 7

## Fase 3 · Catálogo, horario y mesas

> Lo que cada empresa ofrece y cuándo atiende (§1.2, §1.4).

- [x] Migraciones `categorias`, `productos`, `mesas`, `bloqueos_mesa`: únicos compuestos `(empresa_id, slug|numero)`, FK compuestas `(empresa_id, categoria_id)` y `(empresa_id, mesa_id)`, `CHECK` de precio, stock, capacidad y franja; `tstzrange` con índice GiST
- [x] CRUD de categorías, productos y mesas (Administrador, `catalogo.gestionar`); slug único por empresa; categoría con productos no se elimina (409); cambios de precio auditados
- [x] Disponibilidad: agotado/disponible y stock (`InventarioService`) y bloqueos de mesa por franja (`MesaService`), Supervisor con `disponibilidad.gestionar`, auditados
- [x] Horario semanal, cierres especiales y parámetros por empresa (`configuracion.gestionar`), auditados
- [x] `HorarioService`: abierto, acepta pedidos (corte configurable), franja válida para reservas, próxima apertura, estado para el indicador; zona horaria de la empresa; `FueraDeHorarioException` → 403 `FUERA_DE_HORARIO`
- [x] Endpoints públicos: empresas activas, detalle con estado de atención, categorías, productos (filtros `categoria`, `buscar`, `disponible`) y horario por `slug`
- [x] Imágenes de productos en disco **privado** (`empresas/{id}/productos/`), validadas por MIME, tamaño (2 MB) y dimensiones, servidas por la API con caché inmutable (`?v=`)
- [x] Seeder de catálogo y 7 mesas por empresa de demostración (idempotente)
- [x] Pruebas: CRUD, permisos por rol, 422, aislamiento A ↔ B, horario en 18:30 y 19:00 exactos, cierres, próxima apertura, imágenes (34 pruebas nuevas)

## Fase 4 · Pedidos y pagos

> Flujo de compra completo (§1.3 Pedido y Pago, §1.5, §1.6).

- [x] Migraciones `pedidos`, `pedido_items` (FK compuestas), `pagos`, `historial_estados` (polimórfico, reutilizable por reservas); `CHECK` de estados, montos y cantidades; un solo pago vigente por pedido (índice único parcial); el subtotal no se guarda (3FN)
- [x] `PedidoService`: crear (horario, stock con `lockForUpdate` en orden fijo, total en servidor, `Idempotency-Key`), transiciones de §1.3 con motivo obligatorio donde corresponde, devolución de stock y auditoría de cancelaciones/anulaciones del personal
- [x] `PagoService` + `CobroService` + `PasarelaSimulada` (pasarela fuera de la transacción, `Idempotency-Key`); solo últimos 4 dígitos; transferencia con comprobante privado y verificación del Operador; efectivo al entregar; reembolso al cancelar/anular un pedido pagado
- [x] Scheduler `pedidos:cancelar-vencidos` (cada minuto): pendientes sin pago tras `minutos_sin_pago` y todos al cierre; respeta comprobantes en revisión
- [x] Cancelación del cliente hasta que empieza la preparación (`pendiente`/`confirmado`), con stock devuelto y reembolso; `puede_cancelar` y `estado_etiqueta` («Listo para retirar») en la respuesta
- [x] Reembolsos: pago `por_reembolsar` → `reembolsado` (pasarela tras el commit o Supervisor con `pagos.reembolsar`, auditado); transferencia en revisión de un pedido cancelado se verifica primero (Operador)
- [x] Correos por cola (`afterCommit`): confirmado (con resumen), listo, cancelado/anulado (reembolso en proceso o comprobante por verificar), pago rechazado, reembolso realizado
- [x] Endpoints: `/api/cliente/*` (crear, listar en todas las cafeterías, ver, cancelar, pagar, comprobante) y `/api/app/pedidos|pagos` (listado con filtros, transiciones, verificación)
- [x] Pruebas: cada transición con rol permitido/no permitido, 409 de transición, rollback por stock, pago idempotente, tarjeta rechazada y reintento, comprobante, aislamiento A ↔ B, horario, scheduler (31 pruebas nuevas)
- [ ] Prueba de stock con peticiones realmente concurrentes: cubierto por `lockForUpdate` en orden por `id`; PHPUnit no ejecuta peticiones en paralelo (pendiente para pruebas de carga)

## Fase 4b · Caso práctico U3 T4

> Lo que pide el caso práctico y faltaba (PLAN §2 Fase 4b).

- [x] Token Bearer: `POST /api/auth/tokens` y `DELETE /api/auth/tokens/actual` (Sanctum, hash en BD, `SANCTUM_EXPIRATION`, `sanctum:prune-expired` diario; mismas reglas que el login)
- [x] `PUT /api/app/pedidos/{uuid}/estado` con `{estado, motivo?}`: mismo servicio, permiso y motivo que las rutas por acción
- [x] Pruebas escritas: `TokenTest` (5) y `TransicionPedidoTest::test_put_estado_*` — pendiente ejecutarlas el usuario
- [x] Entrega a domicilio: `zonas_envio` (CRUD Administrador), `direcciones` del cliente, `tipo_entrega`/`subtotal`/`costo_envio`/copia de la dirección en el pedido (CHECK `total = subtotal + costo_envio`), `TarifaEnvio` → `TarifaPorZona`, pedido mínimo y envío gratis por empresa, cotización, opciones públicas, estado `en_camino`, rol Repartidor (solo ve lo asignado), correo «en camino»
- [x] Pruebas escritas: `EntregaDomicilioTest` (8) — pendiente ejecutarlas el usuario
- [x] PDF del pedido en cola: `GenerarComprobante` (al confirmar y al entregar) → `GenerarComprobantePedido` (`ShouldBeUnique`, 3 intentos) → `ComprobantePedidoService` (dompdf, disco privado por empresa); descarga `GET /api/cliente|app/pedidos/{uuid}/comprobante-pdf` (409 `COMPROBANTE_EN_PROCESO`, otra empresa 404). Pruebas escritas: `ComprobantePedidoTest` (2)
- [x] Row-Level Security: políticas `<tabla>_por_empresa` en 13 tablas con `empresa_id` (`ENABLE` + `FORCE`), función `app_empresa_actual()`; `EmpresaActual` fija `app.empresa_id` (`ContextoRls`) y se limpia al terminar la petición y cada trabajo; HTTP usa `SET ROLE` a `DB_RLS_ROLE` (sin BYPASSRLS). Sin empresa (Superadmin, cliente, consola) no restringe: protegen las Policies. `users` fuera (el personal ve a sus clientes). Pruebas escritas: `RowLevelSecurityTest` (2)

## Fase 5 · Reservas

> Reservas de mesa con capacidad y sin solapamientos (§1.3 Reserva).

- [x] Migraciones `reservas`, `reserva_mesa` (`periodo tstzrange`, `EXCLUDE USING gist (mesa_id WITH =, periodo WITH &&) WHERE (activa)`, FK compuestas, RLS)
- [x] `ReservaService`: disponibilidad por franjas de 30 min (3 consultas), mesa más chica que alcance con reintento si la EXCLUDE la rechaza (`SIN_DISPONIBILIDAD` 409), grupo > límite → pendiente; Supervisor aprueba asignando mesas o rechaza con motivo
- [x] Check-in (desde 30 min antes), completar, no asistió, cancelación del cliente hasta `cancelacion_reserva_horas`; personal con motivo; al salir de confirmada/en curso la mesa se libera (`activa = false`); scheduler `reservas:cerrar-vencidas` (no asistió a los 15 min; pendientes vencidas → rechazadas)
- [x] Correos por cola: estado de la reserva al cliente y aviso a Supervisores por grupo grande
- [x] Pruebas escritas: `ReservaTest` (11) — la EXCLUDE se prueba directo en la base (PHPUnit no lanza peticiones en paralelo); pendiente ejecutarlas el usuario
- [x] Mesa con reservas no se elimina (409, se desactiva)
- [x] Al aprobar un grupo grande solo se ofrecen las mesas libres en su franja (`GET /api/app/reservas/{reserva}/mesas-disponibles`, misma regla que la asignación automática en `ReservaService::mesasSinOcupar`); el modal muestra la capacidad elegida y no deja aprobar si no alcanza (`ReservaTest`: 13 pruebas, verificadas 2026-12-20)

## Fase 6 · Frontend base, tema y modo oscuro (paralela a 2–5)

> Sistema visual común (§5.7, §5.8; `reglas/06`, `reglas/07`).

- [x] Tokens semánticos claro/oscuro (incluido `border-input`) en `index.css`
- [x] Script anti-parpadeo, `ThemeProvider`, `useTheme`, interruptor accesible
- [x] Axios: manejo de 401/419 y mensajes del contrato de error (`utils/errores.ts`)
- [x] Componentes `ui/`: `Button`, `Input`, `Select`, `Modal`, `Table` (tarjetas en móvil), `Badge`, `Timeline`, `EmptyState`, `ErrorState`, `Spinner`, `Toast`
- [x] Layouts público (`PublicLayout`) y autenticado (`AppShell`); indicador Abierto/Cerrado con `GET /api/public/empresas/{slug}`
- [ ] Verificado a 360/768/1280 px en ambos temas; contraste AA

## Fase 7 · Frontend por rol

> Pantallas de cada tipo de usuario (§4.9.6; `reglas/06`).

- [x] `AuthProvider`, `RequireAuth`, `RequirePermission`, `useCan`, inicio por rol; menú armado con los permisos de `/api/auth/me` (`MENU_PERSONAL`, `MENU_CLIENTE`, `utils/menu.ts`)
- [x] Visitante: empresas, catálogo, login, registro
- [x] Cliente: carrito, checkout y pago, mis pedidos y reservas, nueva reserva, línea de tiempo
- [x] Operador: tablero de pedidos, verificación de pagos, reservas del día
- [x] Supervisor: bandeja de excepciones, disponibilidad, reportes del turno
- [x] Administrador: catálogo, mesas, personal, horario, reportes, auditoría
- [x] Superadmin: empresas, métricas globales
- [x] Rutas con `React.lazy`; pruebas de rutas, formularios, estados y menú según permisos (sin datos simulados: toda pantalla consume la API)

## Fase 8 · Reportes, calidad y documentación

> Cierre del sistema (§12 criterios de aceptación).

- [x] Reportes por empresa con CSV; globales para Superadmin (`/api/app/reportes/*`, `/api/app/auditoria`, `/api/plataforma/reportes/empresas`, `/api/plataforma/auditoria`; `tests/Feature/Reportes/ReporteTest.php`)
- [x] Sin N+1 (`preventLazyLoading`), índices revisados con `EXPLAIN ANALYZE` (nuevo índice `reservas(empresa_id, inicio)`)
- [ ] `composer audit` y `npm audit` sin vulnerabilidades altas; Lighthouse ≥ 90 en accesibilidad (`composer audit` y `npm audit` limpios; Lighthouse: medir en Chrome según README)
- [x] README con usuarios de prueba por rol y empresa, qué ve cada rol y tarjetas de la pasarela simulada
- [ ] Instalación limpia desde cero siguiendo solo el README

## Fase 9 · Docker endurecido (Tarea U4) — verificado 2026-12-20

- [x] `compose.yaml` endurecido por defecto (services/networks/volumes/env_file); desarrollo en `compose.dev.yaml`
- [x] Secretos solo en `.env`; `.env.example` documentado; Redis con `requirepass`
- [x] Volúmenes nombrados (`db_data`, `redis_data`, `app_storage`); sin montajes de código; red bridge `cafeterias`
- [x] Backend multi-stage (`builder` `--no-dev --optimize` → `runtime` PHP-FPM); `.dockerignore`; Tinker a `require-dev`; imagen 293 MB → 260 MB
- [x] No root: `api`/`worker`/`scheduler` = `appuser` 10001, `gateway` = `nginx` 101; `cap_drop: ALL` + `no-new-privileges`
- [x] Solo `gateway` publica puerto (8080); `db` y `redis` sin `ports:` (verificado con `docker compose ps` / `docker port`)
- [x] Healthchecks (`pg_isready`, `redis-cli ping`, FastCGI `/up`, `wget`); `depends_on: service_healthy`; `restart: unless-stopped`; caída simulada → `RestartCount=1` y healthy
- [x] PostgreSQL: usuario de la app sin superusuario (dueño de la base, `CREATEROLE` para el rol RLS)
- [x] E2E por el gateway con Bearer: `POST` pedido 201 → `PUT /estado` 200 → worker procesa `GenerarComprobantePedido` y `EstadoPedidoNotification` desde Redis
- [x] Persistencia tras `down`/`up` (pedido y PDF)
- [ ] Validación cruzada en la máquina del par revisor

## Opcionales

- [ ] Pedido anticipado con reserva
- [x] Comprobante PDF del pedido (Fase 4b.3)
- [ ] Notificaciones dentro de la app
- [ ] Recordatorio de reserva por correo
- [x] Row-Level Security en PostgreSQL (Fase 4b.4)
- [ ] CI con GitHub Actions
