# PROJECT MAP — Café Exprés

> Mapa arquitectónico del repositorio. Leer **este archivo antes de explorar código**.
> Plataforma multiempresa de pedidos y reservas para cafeterías-restaurantes.
> Asignatura: Framework y Programación Web (UPSE, 7.º semestre) — Práctica 3.
>
> **Papel de cada documento:** este mapa dice *dónde está cada cosa*;
> `REQUIREMENTS_CHECKLIST.md` el *avance*; `ANALISIS_FUNCIONAL.md` *qué falta y por
> qué*; `PLAN_IMPLEMENTACION.md` el *orden de trabajo*; la especificación *qué se
> construye*; `reglas/` *cómo se construye*.
>
> Convención: dominio en español (`Pedido`, `empresa_id`), términos del framework en
> inglés (`Controller`, `useQuery`); textos para personas en español formal (usted).
>
> Actualizado contra el código al cierre de la **Fase 4** — 2026-12-04.

## Visión general

```
Navegador ──► React SPA (Vite :5173)
                 │  /api, /sanctum (proxy de Vite → mismo origen, cookies de Sanctum)
                 ▼
              Laravel 13 API (:8000) ──Eloquent──► PostgreSQL 17 (host :5433)
                 │
                 ├── queue      (php artisan queue:work)  ──► correos ──► Mailpit (:8025)
                 └── scheduler  (php artisan schedule:work)
```

Todo corre en Docker Compose (solo local). Cada servicio se levanta y reconstruye por
separado (`README.md`).

## Documentos raíz

| Archivo | Contenido |
|---|---|
| `PROJECT_MAP.md` | Este archivo. |
| `REQUIREMENTS_CHECKLIST.md` | Avance verificable por fase (fuente de verdad del progreso). |
| `ANALISIS_FUNCIONAL.md` | Brecha entre lo construido y lo que exige la especificación. |
| `PLAN_IMPLEMENTACION.md` | Decisiones tomadas, fases, recomendaciones de producción. |
| `especificaciones_fullstack_laravel_react_postgresql.md` | Requisitos funcionales y técnicos (dominio, estados, roles, multiempresa, paleta, Docker). |
| `reglas/` | Reglas obligatorias de desarrollo (índice en `reglas/README.md`). |
| `CLAUDE.md` | Punto de entrada para agentes: remite a `reglas/`. |
| `README.md` | Instalación y comandos. |
| `compose.yaml`, `compose.dev.yaml`, `.env.example` | Orquestación endurecida (por defecto) y de desarrollo, y sus variables. |

---

## backend/ — API REST (Laravel)

Stack: PHP 8.4 (contenedor; `config.platform.php = 8.4.0`) + Laravel 13 + Sanctum 4 +
PostgreSQL 17. Calidad: Pint, Larastan nivel 6, PHPUnit 12.
Comandos (desde la raíz): `docker compose exec backend php artisan …` ·
`composer lint` · `composer analyse` · `php artisan test`.

| Ruta | Responsabilidad |
|---|---|
| `bootstrap/app.php` | Rutas y `/up`; `statefulApi()`; alias `empresa` → `ResolveEmpresa`; errores de `api/*` con `ApiExceptionRenderer`. |
| `routes/api.php` | Grupos `auth`, `public`, `cliente`, `app`, `plataforma` y `health` (ver «Endpoints»). |
| `routes/web.php` | `GET /` → JSON con nombre y URL de la API (el backend no sirve vistas). |
| `routes/console.php` | Tareas programadas: `pedidos:cancelar-vencidos` cada minuto (servicio `scheduler`). |
| `app/Console/Commands/CancelarPedidosVencidos.php` | Cancela pendientes sin pago tras `minutos_sin_pago` y todos al cierre (respeta comprobantes en revisión). |
| `app/Http/Controllers/HealthController.php` | `GET /api/health`: `select 1` a PostgreSQL → `200 ok` o `503 degraded`, sin exponer el error. |
| `app/Enums/` | `Permiso` (catálogo §4.9.3), `Rol` (nivel, si requiere empresa y matriz §4.9.4; fuente de los seeders), `CodigoError` (códigos del contrato de error), `EstadoPedido` y `EstadoPago` (máquinas de estados §1.3), `MetodoPago`. |
| `app/Support/EmpresaActual.php` | Empresa de la petición (`scoped`); la fija solo `ResolveEmpresa` y se limpia al terminar. |
| `app/Models/Scopes/EmpresaScope.php`, `Models/Concerns/BelongsToEmpresa.php` | Filtro global por empresa y asignación automática de `empresa_id` al crear. |
| `app/Models/` | `Empresa`, `Role`, `Permission`, `User` (rol siempre cargado, permisos cacheados por petición), `AuditLog`, `Configuracion`, `HorarioAtencion`, `CierreEspecial`, `Categoria`, `Producto`, `Mesa`, `BloqueoMesa`, `Pedido`, `PedidoItem` (subtotal calculado), `Pago`, `HistorialEstado`. Traits `Concerns/TieneUuid` (uuid como clave pública) y `Concerns/TieneHistorial` (historial polimórfico de estados). |
| `app/Support/Franja.php`, `app/Casts/FranjaCast.php` | Intervalo `[inicio, fin)` y su conversión a `tstzrange` (bloqueos; reservas en Fase 5). |
| `app/Http/Middleware/ResolveEmpresa.php` | Único middleware propio (`reglas/05`). |
| `app/Http/Controllers/Auth/` | `SesionController` (login, me, logout), `TokenController` (token Bearer: emitir y revocar), `RegistroController`, `ContrasenaController` (recuperación). |
| `app/Http/Controllers/Plataforma/EmpresaController.php` | CRUD de empresas, suspender y reactivar (Superadmin). |
| `app/Http/Controllers/App/` | `UsuarioController`, `CategoriaController`, `ProductoController`, `ImagenProductoController`, `DisponibilidadProductoController`, `MesaController`, `BloqueoMesaController`, `HorarioController`, `CierreEspecialController`, `ConfiguracionController`, `PedidoController`, `TransicionPedidoController` (rutas por acción y `PUT …/estado`), `PagoController` (verificación de transferencias). |
| `app/Http/Controllers/Cliente/` | `PedidoController` (crear, listar en todas las cafeterías, ver, cancelar) y `PagoController` (tarjeta, comprobante, descarga). |
| `app/Http/Controllers/Public/` | `EmpresaController` (activas, detalle con estado) y `CatalogoController` (categorías, productos, horario, imagen). |
| `app/Http/Controllers/Controller.php` | `AuthorizesRequests` y `porPagina()` (1–100, por defecto 20). |
| `app/Http/Requests/{Auth,Empresas,Usuarios,Catalogo,Mesas,Horario,Pedidos}/` | Validación; `ReglasUsuario` y `ReglasEmpresa` comparten reglas de formato. Los de personal autorizan antes de validar. |
| `app/Http/Resources/` | `UserResource`, `PerfilResource` (+ permisos), `EmpresaResource`, `EmpresaPublicaResource`, `CategoriaResource`, `ProductoResource` (`imagen_url` relativa), `MesaResource`, `BloqueoMesaResource`, `HorarioAtencionResource`, `CierreEspecialResource`, `ConfiguracionResource`, `PedidoResource` (contacto del cliente solo para el personal), `PagoResource` (solo últimos 4 dígitos). |
| `app/Policies/` | `Concerns/VerificaEmpresa` (otra empresa → 404), `UserPolicy`, `EmpresaPolicy`, `CatalogoPolicy` (categorías, productos, mesas y bloqueos; registrada en `AppServiceProvider`), `ConfiguracionPolicy`, `PedidoPolicy` (cliente: lo propio, ajeno → 404; personal: procesar, cancelar, anular), `PagoPolicy`. |
| `app/Services/Usuarios/` | `AuthService` (credenciales, registro, recuperación), `UserService` (personal, revocación de sesiones, último Superadmin). |
| `app/Services/Catalogo/` | `CatalogoService` (CRUD, slug único, imágenes en disco privado), `InventarioService` (disponibilidad y stock), `ProductoQuery` (listado compartido). |
| `app/Services/Mesas/MesaService.php` | Bloqueos de mesas por franja. |
| `app/Services/Pedidos/PedidoService.php` | Crear pedido (horario, stock con `lockForUpdate`, total en servidor, idempotencia) y transiciones §1.3; cancelar/anular devuelve stock y libera el pago. |
| `app/Services/Pagos/` | `PagoService` (estados del pago, reembolso), `CobroService` (tarjeta fuera de la transacción, comprobante, verificación), `Pasarela/` (`PasarelaPago`, `PasarelaSimulada`, `DatosTarjeta` sin persistir). |
| `app/Services/Envios/` | `EnvioService` (domicilio activo, zona, pedido mínimo, envío gratis), `TarifaEnvio` (interfaz) → `TarifaPorZona`. `PedidoService` usa `DatosEntrega` y expone `cotizar`, `asignarRepartidor`, `enviar`. |
| `app/Services/Pedidos/ComprobantePedidoService.php` | PDF del pedido (vista `resources/views/pdf/comprobante-pedido.blade.php`); lo encola `Listeners/GenerarComprobante` → `Jobs/GenerarComprobantePedido`. |
| `app/Support/ContextoRls.php` | Fija/limpia `app.empresa_id` en PostgreSQL para RLS (lo llama `EmpresaActual`); migración `2026_12_09_000001_activar_row_level_security`. |
| `app/Services/Reservas/ReservaService.php` | Reservas §1.3: crear (auto-asignación con EXCLUDE), disponibilidad, aprobar/rechazar, check-in, completar, no asistió, cancelar; `Console/Commands/CerrarReservasVencidas`. |
| `app/Services/Reportes/ReporteService.php` | Reportes §4.9.3: ventas por día, más vendidos, reservas (inasistencia, ocupación), del día y por empresa; `AuditoriaQuery` (operaciones vs completa); CSV con `app/Support/Csv.php` (BOM, anti-inyección de fórmulas). |
| `app/Services/Horario/HorarioService.php` | Reglas de §1.4: abierto, corte de pedidos, franja válida, próxima apertura; edición de horario y cierres. |
| `app/Services/Empresas/ConfiguracionService.php` | Parámetros por empresa con auditoría. |
| `app/Services/Empresas/EmpresaService.php` | Alta con primer Administrador, configuración y horario (transacción), edición, suspensión. |
| `app/Events/AccionAuditable.php`, `Listeners/RegistrarAuditoria.php` | Auditoría desacoplada de los servicios; también registra `Auth\Events\Failed`. |
| `app/Events/{PedidoCambioDeEstado,PagoRechazado,PagoReembolsado}.php`, `Listeners/NotificarCliente.php` | Eventos tras el commit → correos al cliente. |
| `app/Exceptions/` | `DominioException` (base), `OperacionNoPermitidaException` (409), `AccesoDenegadoException` (403 con código), `FueraDeHorarioException` (403), `TransicionNoPermitidaException` (409), `ProductoNoDisponibleException` (409, agotado o sin stock), `ApiExceptionRenderer` (contrato de error). |
| `app/Notifications/` | `RestablecerContrasena`, `EstadoPedidoNotification` (confirmado con resumen, listo, cancelado/anulado), `PagoRechazadoNotification`, `PagoReembolsadoNotification`; en cola tras el commit. |
| `app/Providers/AppServiceProvider.php` | `EmpresaActual` scoped, `preventLazyLoading`, `Password::defaults`, Gates por permiso + `Gate::before`, limitadores `auth` y `api`, enlace `PasarelaPago` → `PasarelaSimulada`. |
| `config/plataforma.php` | URL del frontend, Superadmin inicial, contraseña de demostración, horario y zona horaria por defecto. |
| `lang/es/` | `validation`, `auth`, `passwords` en español formal. |
| `config/cors.php` | Orígenes desde `FRONTEND_URL`; `supports_credentials = true`. |
| `config/*.php` | Configuración estándar de Laravel (sesión, cola y caché en base de datos). |
| `database/migrations/0001_01_01_000000…000002` | `users`, `password_reset_tokens`, `sessions`, `cache`, `jobs`, `failed_jobs`. |
| `database/migrations/0001_01_01_000003_enable_postgres_extensions.php` | Extensión `btree_gist` (para `EXCLUDE` de reservas). |
| `database/migrations/2026_12_04_…_personal_access_tokens` | Tokens de Sanctum. |
| `database/migrations/2026_12_05_*` | `empresas`; `roles`/`permissions`/`permission_role`; ajuste de `users` + *trigger* `users_empresa_segun_rol`; `audit_logs`; `configuraciones`, `horarios_atencion`, `cierres_especiales`. |
| `database/migrations/2026_12_06_*` | `categorias` + `productos` (FK compuesta); `mesas` + `bloqueos_mesa` (`tstzrange`, GiST). |
| `database/migrations/2026_12_07_000001_…` | `pedidos`, `pedido_items`, `pagos` (un vigente por pedido, índice parcial), `historial_estados` (polimórfico). |
| `database/seeders/` | `RolesYPermisosSeeder`, `SuperadminSeeder`, `EmpresasDemoSeeder`, `CatalogoDemoSeeder` (idempotentes), `DatabaseSeeder` (demo solo fuera de producción). |
| `database/factories/` | `EmpresaFactory` (`conHorario()`, `suspendida()`), `UserFactory` (`personal()`, `superadmin()`, `inactivo()`), `CategoriaFactory`, `ProductoFactory` (`conStock()`, `agotado()`), `MesaFactory`, `PedidoFactory` (sin líneas; los pedidos reales se crean por `PedidoService`). |
| `tests/TestCase.php` | Siembra roles y permisos; helpers `spa()` y `personal()`. |
| `tests/Feature/` | `HealthTest`, `Auth/`, `Plataforma/`, `App/UsuarioTest`, `Multiempresa/AislamientoTest`, `RolesYPermisosTest`, `Catalogo/` (admin, disponibilidad), `Horario/` (servicio y API), `Publico/CatalogoPublicoTest`, `Pedidos/` (cliente, transiciones, pagos, scheduler). |
| `phpunit.xml` | Pruebas contra PostgreSQL real, base `cafeterias_test` (forzada también en `$_SERVER`). |
| `pint.json`, `phpstan.neon` | Estilo (preset laravel) y análisis estático (nivel 6). |
| `Dockerfile` | Multi-etapa: `base` (PHP-FPM 8.4 + `pdo_pgsql`, `intl`, `zip`, `bcmath`, `pcntl`, `opcache`), `dev` (`artisan serve --no-reload`, 4 workers, usuario `app`), `prod` (Composer sin dev, OPcache, PHP-FPM, `www-data`). |
| `docker/entrypoint.sh` | Solo el contenedor `backend` (`BOOTSTRAP=true`) crea `.env`, ejecuta `composer install` y genera `APP_KEY`; `queue` y `scheduler` esperan a `vendor/`. **Nunca migra.** |
| `docker/php/dev.ini`, `prod.ini` | Ajustes de PHP por etapa. |
| `.env.example` | Variables del backend (en Docker, Compose sobrescribe `DB_*`, `MAIL_*`, `APP_URL`, `FRONTEND_URL`). |

Estructura destino de `app/` (por dominio): `reglas/03-backend-laravel.md`.

## frontend/ — SPA (React)

Stack: React 19 + TypeScript 6.0 (fijado: `typescript-eslint` no soporta TS 7) +
Vite 8 + Tailwind CSS 4 + React Router 8 + TanStack Query 5 + Axios + React Hook Form +
Zod 4. Pruebas: Vitest 5 + Testing Library. Calidad: ESLint (typescript-eslint
`strict`) + Prettier.
Comandos: `npm run dev | build | test | lint | typecheck | format | format:check`.

| Ruta (`src/`) | Responsabilidad |
|---|---|
| `main.tsx` | Monta React con `QueryClientProvider` (`staleTime` 30 s, sin refetch al enfocar). |
| `App.tsx` | Página temporal de la Fase 1: título y `SystemStatus`. Será el router en la Fase 7. |
| `index.css` | Tailwind + paleta turquesa y tokens semánticos (`background`, `surface`, `text`, `border-input`, `link`, `ring`, `danger`…) que cambian con `.dark`. |
| `index.html` | Script anti-parpadeo del tema (clave `tema` en `localStorage`). |
| `components/ui/` | Componentes genéricos exportados por `index.ts` (Button, Input, Select, Modal, Table, Badge, Timeline, EmptyState, ErrorState, Spinner, Toast). |
| `components/layout/` | `PublicLayout`, `AppShell` (sidebar lg+, menú móvil), `PageHeader`, `ThemeToggle`, `Marca`. |
| `context/` + `hooks/` | `ThemeProvider`/`useTheme`, `ToastProvider`/`useToast`. |
| `services/api.ts` | Axios único: CSRF de Sanctum, reintento en 419, evento `sesion:expirada` en 401. |
| `utils/` | `errores.ts` (mensaje/código/errores 422 del contrato), `formato.ts` (fecha, hora, moneda), `cn.ts`. |
| `routes/router.tsx` | Rutas con `React.lazy`; páginas en `pages/`. |
| `constants/navigation.constants.ts` + `utils/menu.ts` | Menú por permisos (`MENU_PERSONAL`, `MENU_CLIENTE`); `inicioPara` decide la pantalla inicial. Las rutas del panel toman sus permisos de aquí. |
| `context/AuthProvider` · `routes/RequireAuth`, `RequirePermission`, `InicioPanel` | Sesión (`/api/auth/me` en TanStack Query), guards y redirección por rol; `hooks/useCan`. |
| `context/CarritoProvider` | Carrito del cliente (una cafetería, `localStorage`); el backend recalcula el total. |
| `hooks/useMutacion`, `hooks/useFormularioModal` | Mutación con invalidación y aviso; formularios crear/editar en `FormModal` con errores 422. |
| `components/ui/QueryState` | Cargando / error / vacío / contenido para toda vista con datos. |
| `services/*.service.ts` | `http.ts` (datos, páginas, `Idempotency-Key`), `auth`, `catalogo`, `pedidos`, `reservas`, `administracion`, `plataforma`. |
| `pages/` · `pages/app/` · `pages/plataforma/` | Público y cliente · panel de la empresa · Superadmin. |
| `pages/app/ConfiguracionPage` · `features/horario/components/CierresEspeciales` · `features/catalogo/components/ImagenProducto` | Parámetros y zonas de envío · cierres especiales (en Horario) · imagen del producto (`components/ui/FileInput`). |
| `features/empresas/` | Listado y detalle público de cafeterías; `EstadoApertura` (Abierto/Cerrado). |
| `services/api.ts` | Cliente Axios único: `baseURL` `${VITE_API_URL}/api`, `withCredentials`, `withXSRFToken`, timeout 15 s. |
| `services/health.service.ts` | `getHealth()` → `GET /api/health`. |
| `features/health/hooks/useHealth.ts` | `useQuery` con `QUERY_KEYS.health`. |
| `features/health/SystemStatus.tsx` (+ `.test.tsx`) | Estado de API y base: cargando, error con "Reintentar", contenido. |
| `constants/query-keys.constants.ts` | `QUERY_KEYS`. |
| `constants/messages.constants.ts` | `MESSAGES` (español formal). |
| `test/setup.ts` | `jest-dom` + limpieza tras cada prueba. |
| `vite-env.d.ts` | Tipado de `VITE_API_URL`. |

| Archivo (raíz de `frontend/`) | Responsabilidad |
|---|---|
| `vite.config.ts` | Plugins React + Tailwind; servidor `:5173` con proxy `/api` y `/sanctum` → `API_PROXY_TARGET`; *polling* si `VITE_USE_POLLING=true`; configuración de Vitest (`jsdom`). |
| `eslint.config.js`, `.prettierrc.json` | Reglas de lint (prohíbe `any`, exige `import type`) y formato. |
| `index.html` | `lang="es"`, `theme-color` `#20b2aa`, título. |
| `Dockerfile` | `dev` (Vite, usuario `node`, `npm install` al arrancar), `build` (`npm ci` + `vite build`), `prod` (Nginx 1.29). |
| `docker/nginx.conf` | Producción: fallback a `index.html`, `/assets/` inmutable, `index.html` sin caché, gzip, cabeceras de seguridad. |

Estructura destino de `src/`: `reglas/06-frontend-react.md`.

## Docker

**`compose.yaml` (endurecido, por defecto; proyecto `cafeterias-prod`):** `gateway`
(`frontend/Dockerfile` target `prod`, Nginx no-root, único puerto publicado `APP_PORT`→8080,
FastCGI a `api:9000` en `frontend/docker/nginx.conf`) · `api`/`worker`/`scheduler`
(`backend/Dockerfile` target `runtime`, PHP-FPM, `appuser` 10001; `backend/docker/entrypoint.prod.sh`,
`healthcheck.sh`, `php/fpm-pool.conf`) · `db` (`docker/postgres/Dockerfile` +
`prod/01-usuario-aplicacion.sh`: usuario de la app sin superusuario) · `redis` (con clave).
Red bridge `cafeterias`; volúmenes `db_data`, `redis_data`, `app_storage`. Diagrama y
verificación: `README.md`.

**`compose.dev.yaml` (desarrollo; usar `-f` o `COMPOSE_FILE` en `.env`):**

| Servicio | Puerto host | Notas |
|---|---|---|
| `db` | `5433` | `postgres:17-alpine`; volumen `db_data`; crea `cafeterias_test` en el primer arranque (`docker/postgres/init/`). |
| `backend` | `8000` | Healthcheck `GET /up`; volumen `backend_vendor`. |
| `queue` | — | Misma imagen que `backend`. |
| `scheduler` | — | Misma imagen que `backend`. |
| `frontend` | `5173` | Sin `depends_on`: se levanta solo; volumen `frontend_node_modules`. |
| `mailpit` | `8025` | `axllent/mailpit:v1.27`. |

## Endpoints

| Método y ruta | Acceso | Respuesta |
|---|---|---|
| `GET /api/health` | Público | `200 {status: "ok", database: "ok", time}` · `503 {status: "degraded", database: "unavailable"}` |
| `GET /up` | Público | Salud del framework (healthcheck de Docker). |
| `GET /` | Público | `{name, api}` |
| `GET /sanctum/csrf-cookie` | Público | Cookie `XSRF-TOKEN` para la SPA |
| `POST /api/auth/login` · `register` · `forgot-password` · `reset-password` | Público, `throttle:auth` | Perfil con permisos / mensaje |
| `GET /api/auth/me` · `POST /api/auth/logout` | Sesión | Perfil con permisos / `204` |
| `GET·POST /api/app/usuarios`, `GET·PATCH /api/app/usuarios/{uuid}`, `POST …/{uuid}/desactivar·activar` | Personal con `usuarios.gestionar`, `empresa` | Personal de su empresa |
| `GET·POST /api/plataforma/empresas`, `GET·PATCH …/{uuid}`, `POST …/{uuid}/suspender·reactivar` | Superadmin (`can:plataforma`) | Empresas |

| `GET /api/public/empresas` · `GET /api/public/empresas/{slug}` | Público | Empresas activas · detalle con `horario` (abierto, acepta pedidos, cierra a, próxima apertura) |
| `GET /api/public/empresas/{slug}/categorias·productos·horario` · `GET …/productos/{uuid}/imagen` | Público, `empresa` | Catálogo visible, horario semanal y cierres, imagen |
| `apiResource /api/app/categorias·productos·mesas` | `catalogo.ver` / `catalogo.gestionar` | CRUD del catálogo y mesas |
| `POST·DELETE /api/app/productos/{uuid}/imagen` · `PATCH …/disponibilidad` | `catalogo.gestionar` · `disponibilidad.gestionar` | Imagen · agotado y stock |
| `GET·POST /api/app/mesas/{uuid}/bloqueos` · `DELETE /api/app/bloqueos/{uuid}` | `disponibilidad.gestionar` | Bloqueos por franja |
| `GET·PUT /api/app/horario` · `GET·POST·DELETE /api/app/cierres-especiales` · `GET·PATCH /api/app/configuracion` | `configuracion.gestionar` (lectura de horario: `catalogo.ver`) | Horario, cierres y parámetros |

| `POST /api/cliente/empresas/{slug}/pedidos` (cabecera `Idempotency-Key`) | Cliente, `empresa` | `201` pedido · `200` si la clave se repite |
| `GET /api/cliente/pedidos` · `GET …/{uuid}` · `POST …/{uuid}/cancelar` | Cliente (solo lo propio; ajeno → 404) | Pedidos en todas las cafeterías; cancela en `pendiente`/`confirmado` |
| `POST /api/cliente/pedidos/{uuid}/pago/tarjeta` (`Idempotency-Key`) · `…/pago/comprobante` · `GET /api/cliente/pagos/{uuid}/comprobante` | Dueño del pedido | Pago (`rechazado` con motivo responde `200`) |
| `GET /api/app/pedidos` (`estado`, `desde`, `hasta`, `codigo`) · `GET …/{uuid}` | `pedidos.ver_todos` | Pedidos de la empresa |
| `POST /api/app/pedidos/{uuid}/confirmar·preparar·listo·entregar` | `pedidos.procesar` | Transición (409 si no aplica) |
| `POST /api/app/pedidos/{uuid}/cancelar·anular` (`motivo`) | Pendiente: `pedidos.procesar`; confirmado: `pedidos.cancelar_confirmados`; anular: `pedidos.anular` | Cancela/anula, devuelve stock y reembolsa |
| `GET /api/app/pagos` (`estado`, por defecto `en_revision`) · `POST …/{uuid}/aprobar·rechazar` · `GET …/{uuid}/comprobante` | `pagos.verificar` | Verificación de transferencias |
| `POST /api/app/pagos/{uuid}/reembolsar` (`motivo` opcional) | `pagos.reembolsar` (Supervisor) | `por_reembolsar` → `reembolsado` |

## Datos y contratos clave

- Base: tablas de Fases 2–4 + framework + `btree_gist`. Reservas: Fase 5.
- `ResolveEmpresa` resuelve el `slug` aunque la acción no tipe `Empresa`; el route model binding corre antes que el middleware, por eso cada Policy verifica la empresa (`VerificaEmpresa`).
- Contrato de error `{message, code, errors?}` implementado (`ApiExceptionRenderer`, códigos en `CodigoError`).
- Usuarios de prueba por rol y empresa: `README.md`.

## Notas operativas

- Puertos: PostgreSQL en **5433** para no chocar con un PostgreSQL local en 5432.
- Windows: Vite usa *polling* en Docker; los scripts `.sh` deben tener finales de línea LF (`.gitattributes` lo fuerza).
- `backend/.env` se genera solo en el primer arranque; el `.env` raíz tiene la clave de la base (no versionado).
- `queue` reinicia en bucle si faltan las tablas `jobs`: ejecutar `php artisan migrate` tras la primera instalación.
- Repositorio git (rama `main`); el trabajo de cada fase va en ramas `feature/`, `fix/` o `chore/`.
- `.codegraph/` (índice local de CodeGraph) no se versiona.
