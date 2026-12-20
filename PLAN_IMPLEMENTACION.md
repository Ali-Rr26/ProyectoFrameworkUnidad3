# Plan de implementación

Basado en `especificaciones_fullstack_laravel_react_postgresql.md`.

**Sistema:** plataforma multiempresa para cafeterías-restaurantes con
pedidos para retirar, reservas de mesa, pagos (pasarela simulada,
transferencia, efectivo), correos y horario de atención (hasta 19:00).
**Stack:** Laravel + PostgreSQL + Sanctum, React + TypeScript + Vite +
Tailwind, Docker Compose. **Entorno:** solo local.

---

## 0. Decisiones tomadas

| Tema | Decisión | Sección del spec |
|---|---|---|
| Dominio | Cafetería-restaurante: pedidos para retirar + reservas de mesa | 1, 1.1, 1.2 |
| Multiempresa | Una BD, esquema compartido, `empresa_id` + scopes + FK compuestas. Clientes globales (marketplace). Solo el Superadmin ve todas las empresas | 1.8 |
| Estados | Pedido, Reserva y Pago con transiciones y responsables definidos | 1.3 |
| Supervisor | Sí: excepciones, reembolsos, grupos grandes, disponibilidad, reportes del turno | 4.9.2 |
| Horario | Por empresa, por defecto 08:00–19:00; pedidos hasta 18:30; reservas deben terminar ≤ 19:00 | 1.4 |
| Pagos | Pasarela simulada detrás de una interfaz + transferencia con comprobante + efectivo | 1.5 |
| Cancelación del cliente | Como las apps de retiro en local: hasta que empieza la preparación (`pendiente` o `confirmado`), con devolución de stock y reembolso. Después, solo el Supervisor con motivo (ajusta la tabla §1.3; decidido 2026-12-04) | 1.3 |
| Reembolsos | Pedido cobrado y cancelado/anulado → pago `por_reembolsar`. Tarjeta: la pasarela devuelve tras el commit (si falla, queda para el Supervisor). Transferencia y efectivo: el Supervisor confirma la devolución (`pagos.reembolsar`). Transferencia en revisión de un pedido cancelado: primero la verifica el Operador (`pagos.verificar`); si el dinero llegó, pasa a `por_reembolsar` | 1.3, 4.9.2 |
| Envío a domicilio | Dentro del alcance (decidido 2026-12-05, caso práctico U3 T4; ajusta §1.2): retiro o domicilio por pedido; recargo por zona calculado en el servidor; estado `en_camino` (= «Enviado» del caso práctico); rol Repartidor. Fase 4b.2 | 1.2, 1.3 |
| Autenticación API | Además de la cookie de la SPA, token Bearer con tokens personales de Sanctum (`POST /api/auth/tokens`): hash en BD, vencimiento y revocación inmediata. Sustituye al JWT del caso práctico con la misma propiedad (sin sesión por petición) | 4.9.6 |
| Aislamiento en BD | Row-Level Security de PostgreSQL como segunda capa bajo el filtro global por empresa (Fase 4b.4) | 1.8 |
| Correos | Por cola (driver `database`), capturados con Mailpit en local | 1.6 |
| Despliegue | Solo local con Docker Compose | 10 |

**Reglas de desarrollo:** `reglas/` (arquitectura, reutilización, responsivo, middleware, cierre de tareas).

**Pendiente de tu confirmación** (tienen valor por defecto, no bloquean):

- Límite de personas para aprobar reserva: 6.
- Duración de reserva: 90 min. Cancelación del cliente: hasta 2 h antes.
- Pedido sin pago se cancela a los 30 min.
- Funcionalidades opcionales de 1.2 (pedido anticipado con reserva, PDF, notificaciones en app, recordatorio).

---

## 1. Decisiones técnicas

| Tema | Decisión | Motivo |
|---|---|---|
| Autenticación | Sanctum modo SPA (cookie `HttpOnly` + CSRF) | El token no queda accesible a JavaScript |
| Mismo origen en local | Vite hace *proxy* de `/api` y `/sanctum` al backend | Evita problemas de CORS y cookies entre puertos |
| Multiempresa | Trait `BelongsToEmpresa` + `EmpresaScope` + middleware `ResolveEmpresa` | Aislamiento automático en cada consulta |
| Roles | Gates + Policies nativas + 3 tablas | Sin dependencias nuevas |
| Estados | Enums PHP + servicios de transición (`PedidoService`, `ReservaService`, `PagoService`) | Reglas centralizadas y fáciles de probar |
| Doble reserva | Restricción `EXCLUDE USING gist` en `reserva_mesa` | La BD garantiza que no haya solapamientos |
| Pagos | Interfaz `PasarelaPago` + `PasarelaSimulada` | Cambiar a pasarela real sin tocar el resto |
| Respuestas API | API Resources + formato de error único `{ message, errors?, code }` | Contrato estable |
| Versiones | Verificar al iniciar: PHP 8.3+, Laravel estable vigente, PostgreSQL 16/17, Node LTS, Tailwind v4 | Fijar en `composer.json`, `package.json` e imágenes |

---

## 2. Fases

Cada fase termina con linters sin errores, pruebas en verde y README
actualizado.

### Fase 1 — Infraestructura y Docker ✅ (completada y reverificada 2026-12-04)

1. Estructura: `backend/`, `frontend/`, `docker-compose.yml`, `.env.example`, `README.md`, `.gitignore`.
2. Proyecto Laravel (`pdo_pgsql`) y proyecto Vite React-TS.
3. Dockerfiles multi-etapa (`dev` con recarga en caliente; `prod` preparado para el futuro).
4. Compose: `db` (healthcheck, volumen, `btree_gist`), `backend`, `queue`, `scheduler`, `frontend`, `mailpit`.
5. Verificar todos los comandos de la tabla 10.2 (levantar y reconstruir por separado).
6. ESLint + Prettier (frontend), Pint + Larastan (backend).

**Listo cuando:** `docker compose up -d` levanta todo; `--build backend` y `--build frontend` funcionan por separado; `GET /up` responde 200; Mailpit abre en `:8025`.

### Fase 2 — Empresas, autenticación, roles y aislamiento ✅ (completada 2026-12-04)

1. Migraciones: `empresas`, `roles`, `permissions`, `permission_role`, `users` (`role_id`, `empresa_id` nullable con `CHECK`, `is_active`), `audit_logs`, `configuraciones`, `horarios_atencion`, `cierres_especiales`.
2. Trait `BelongsToEmpresa`, `EmpresaScope`, `EmpresaActual` y el único middleware propio `ResolveEmpresa` (incluye empresa suspendida). Limitadores `auth`/`api` y Gate `plataforma` (ver `reglas/05-middleware.md`).
3. Seeders idempotentes: roles, permisos, matriz 4.9.4, Superadmin (credenciales desde `.env`), 2 empresas con personal de cada rol.
4. Sanctum SPA: `csrf-cookie`, `login`, `logout`, `register` (siempre Cliente), `GET /api/me` (usuario, rol, permisos, empresa).
5. Recuperación de contraseña (correo vía Mailpit).
6. Plataforma (Superadmin): CRUD de empresas, alta con primer Administrador en transacción, suspender/reactivar.
7. Gestión de personal por empresa con reglas 4.9.5 (sin escalada, último Superadmin, revocación de sesiones).
8. Rate limiting: credenciales (login, registro, recuperación) 5/min por IP + correo (`reglas/05`), API 60/min por usuario.
9. Pruebas: 401/403/404 por rol, escalada, **aislamiento entre empresa A y B en cada endpoint**.

**Listo cuando:** la matriz 4.9.4 y el aislamiento están cubiertos por pruebas.

### Fase 3 — Catálogo, horario y mesas ✅ (completada 2026-12-04)

1. Migraciones: `categorias`, `productos`, `mesas` con `empresa_id`, únicos compuestos y `CHECK`.
2. CRUD de catálogo y mesas (Administrador), disponibilidad/agotado y bloqueos (Supervisor).
3. Configuración de horario y cierres por empresa; servicio `HorarioService` (¿está abierto?, próximo horario, ¿franja válida?).
4. Endpoints públicos: listado de empresas activas, catálogo y horario por `slug`.
5. Subida de imágenes de productos (`empresas/{id}/productos/`, disco privado servido por la API).
6. Pruebas de CRUD, permisos, horario (incluido 18:30 y 19:00 exactos) y aislamiento.

### Fase 4 — Pedidos y pagos ✅ (completada 2026-12-04)

1. Migraciones: `pedidos`, `pedido_items` (FK compuestas), `pagos`, `historial_estados`.
2. `PedidoService`: crear (horario, stock con `lockForUpdate`, total calculado en backend), transiciones de 1.3, devolución de stock.
3. `PagoService` + `PasarelaSimulada` con `Idempotency-Key`; transferencia con comprobante privado; efectivo al entregar.
4. Tareas programadas: cancelar pendientes sin pago (30 min) y al cierre.
5. Correos por cola: confirmado, listo, cancelado/anulado, pago rechazado.
6. Pruebas: cada transición con rol permitido y no permitido, rollback, stock concurrente, pago idempotente, horario.

### Fase 4b — Caso práctico U3 T4 (flujos de trabajo del backend)

Cubre lo que pide el caso práctico y el proyecto aún no tenía. Cuatro ramas desde main,
en este orden; ninguna agrega middleware (reglas/05).

1. **`feature/tokens-api-y-estado-pedido`** ✅ (2026-12-05): `POST /api/auth/tokens`
   (email, password, dispositivo → token Bearer, se muestra una vez) y
   `DELETE /api/auth/tokens/actual`; reutiliza `AuthService` (inactivos, empresa
   suspendida, `throttle:auth`); vence con `SANCTUM_EXPIRATION`; `sanctum:prune-expired`
   diario. `PUT /api/app/pedidos/{uuid}/estado` `{estado, motivo?}`: adaptador que llama a
   los mismos métodos de `PedidoService`, con el mismo permiso y motivo obligatorio.
2. **`feature/entrega-a-domicilio`** ✅ (2026-12-05): `zonas_envio` (por empresa), `direcciones` (del
   cliente), campos en `pedidos` (`tipo_entrega`, `subtotal`, `costo_envio`, copia de la
   dirección, `repartidor_id`; CHECK `total = subtotal + costo_envio`); interfaz
   `TarifaEnvio` (`TarifaPorZona`) enlazada en el contenedor; `POST
   /cliente/empresas/{slug}/envio/cotizar`; estado `en_camino` solo para domicilio
   (migración que reemplaza el CHECK, sin `migrate:fresh`); rol Repartidor con asignación
   por el Operador (misma empresa); correo «va en camino». Cancelación del cliente: misma
   regla (hasta antes de preparar); `en_camino` solo el Supervisor con motivo y reembolso.
3. **`feature/comprobante-pdf-pedido`** ✅ (2026-12-05): al confirmarse el pedido, listener en cola →
   `GenerarComprobantePedido` (`ShouldBeUnique`, reintentos) → `ComprobantePedidoService`
   (dompdf + Blade) → disco privado `empresas/{uuid}/pedidos/{uuid}.pdf`; descarga para el
   cliente y el personal con `PedidoPolicy` (otra empresa: 404; aún no generado: 409
   `COMPROBANTE_EN_PROCESO`). Incluye subtotal, envío y total; solo últimos 4 dígitos.
4. **`feature/aislamiento-rls-postgresql`** ✅ (2026-12-05; simplificado: sin `app.user_id` ni `app.bypass`, ver checklist): políticas RLS en las tablas con `empresa_id`
   (pedidos y pagos también por `user_id` del cliente; tablas hijas por `EXISTS`);
   variables `app.empresa_id`, `app.user_id`, `app.bypass` fijadas en `EmpresaActual` y
   limpiadas al terminar la petición y cada trabajo de cola; `bypass` explícito y auditado
   para el Superadmin y los comandos programados; usuario de BD de la aplicación sin
   `BYPASSRLS` y `FORCE ROW LEVEL SECURITY`. Riesgo: PgBouncer en modo transacción.

**Diferencias con el caso práctico (se justifican, no se cambian):**

- *Nombres de estados:* Pendiente = `pendiente`, Pagado = `confirmado`, Procesando =
  `en_preparacion`, Enviado = `en_camino` (domicilio) o `listo` (retiro), Cancelado =
  `cancelado`/`anulado`. Es la misma máquina de estados (409 si la transición no vale).
- *Esquema compartido con `empresa_id`* en lugar de una base por empresa: una sola
  migración, bajo costo con muchas empresas y reportes del Superadmin; la RLS (4b.4) cubre
  el riesgo de un olvido en el código.
- *`preventLazyLoading` en desarrollo:* se sigue usando Eloquent; solo se obliga a cargar
  relaciones con `with()` para evitar N+1. En producción no lanza error.

### Fase 5 — Reservas ✅ (2026-12-05)

1. Migraciones: `reservas`, `reserva_mesa` con `tstzrange` + `EXCLUDE USING gist`.
2. `ReservaService`: disponibilidad por franja, asignación automática de mesas, confirmación automática o pendiente por grupo grande.
3. Check-in, completar, inasistencia automática (15 min), cancelación (cliente hasta 2 h antes).
4. Correos: confirmada, rechazada, cancelada; aviso a Supervisores de grupos grandes.
5. Pruebas: doble reserva simultánea (debe fallar una con `409`), franjas fuera de horario, aislamiento.

### Fase 6 — Frontend base, tema y modo oscuro (en paralelo a Fases 2–5) ✅

Datos siempre del backend real (sin mocks en la app; los mocks solo existen en pruebas unitarias).

1. Tokens de la paleta turquesa y del modo oscuro (spec 5.7–5.8), script anti-parpadeo, `useTheme`.
2. Axios centralizado (`withCredentials`, CSRF, manejo de 401/419), `QueryClient`.
3. Componentes base: `Button`, `Input`, `Select`, `Modal`, `Table`, `Badge` de estado, `Timeline`, `EmptyState`, `ErrorState`, `Spinner`, `Toast`.
4. Layouts público y autenticado; indicador "Abierto / Cerrado".

### Fase 7 — Frontend por rol ✅

El menú se arma con los permisos del usuario (no con el nombre del rol): `constants/navigation.constants.ts` define cada ítem con sus permisos y ámbito (`empresa`/`plataforma`); las mismas definiciones protegen las rutas del panel.

1. `AuthProvider` (`/api/me`), `<RequireAuth>`, `<RequirePermission>`, `useCan()`, redirección por rol.
2. Formularios con React Hook Form + Zod y errores 422 de Laravel.
3. Vistas:
   - **Visitante:** listado de cafeterías, catálogo por empresa, login, registro.
   - **Cliente:** carrito, checkout y pago, mis pedidos y reservas (todas las empresas), nueva reserva, línea de tiempo.
   - **Operador:** tablero de pedidos por columnas de estado, verificación de pagos, reservas de hoy con check-in.
   - **Supervisor:** lo anterior + bandeja de excepciones, disponibilidad del día, reportes del turno.
   - **Administrador:** catálogo, mesas, personal, horario, reportes, auditoría.
   - **Superadmin:** empresas, métricas globales, auditoría de plataforma.
4. Rutas diferidas por rol (`React.lazy`).
5. Pruebas: rutas protegidas, formularios, estados de carga/vacío/error, menú según permisos.

### Fase 8 — Reportes, calidad y documentación

1. ✅ Reportes por empresa (ventas por día, más vendidos, ocupación, inasistencias) con CSV; globales para Superadmin. Auditoría: Supervisor ve operaciones (`AuditoriaQuery::OPERACIONES`), Administrador toda la de su empresa, Superadmin la global.
2. ✅ N+1 (`Model::preventLazyLoading()`), índices, `EXPLAIN ANALYZE` de consultas principales: se agregó `reservas(empresa_id, inicio)` para las reservas por fecha.
3. `composer audit`, `npm audit`, Lighthouse (accesibilidad ≥ 90 en ambos temas).
4. ✅ README: requisitos, primera instalación, comandos Docker, usuarios de prueba por rol y empresa, tarjetas de prueba de la pasarela, Mailpit, pruebas.
5. Prueba de instalación limpia desde cero siguiendo solo el README.

### Opcionales (después de la Fase 8)

Pedido anticipado con reserva → PDF del pedido → notificaciones en app → recordatorio de reserva → Row-Level Security en PostgreSQL → CI con GitHub Actions.

### Fase 9 — Docker endurecido (Tarea U4) ✅ (verificada 2026-12-20)

`compose.yaml` pasa a ser el despliegue por defecto; el entorno anterior queda en
`compose.dev.yaml`. Decisiones: PHP-FPM + Nginx (FastCGI) en lugar de FrankenPHP (imagen de
492 MB frente a 260 MB); el frontend compilado actúa de gateway y es el único puerto publicado;
usuario de base de datos sin superusuario; Redis con clave; `cap_drop: ALL` y
`no-new-privileges`. Detalle y verificación en `README.md` y `REQUIREMENTS_CHECKLIST.md`.

---

## 3. Recomendaciones para producción (etapa futura)

No aplican mientras el sistema sea local, pero el diseño ya las permite:

- **Proxy inverso único** (Caddy/Nginx) con HTTPS: frontend en `/`, API en `/api`; BD sin puerto público.
- **Backend:** `APP_DEBUG=false`, cachés de Laravel (`config`, `route`, `view`, `event`), OPcache, `composer --no-dev --optimize-autoloader`, migraciones como paso explícito de despliegue.
- **Sesión:** cookies `Secure`, `HttpOnly`, `SameSite=Lax`.
- **Seguridad:** HSTS, CSP, `X-Content-Type-Options`, `Referrer-Policy`, `X-Frame-Options`; rate limiting; secretos fuera de las imágenes.
- **Multiempresa:** Redis si hay varias instancias (la RLS se activa en la Fase 4b.4).
- **Pagos:** reemplazar `PasarelaSimulada` por una pasarela real con webhooks firmados.
- **Mejora futura — envíos:** reembolso parcial sin el costo de envío cuando la entrega
  falla por el cliente; tarifa por distancia (PostGIS); factura electrónica del SRI.
- **Correo:** proveedor SMTP real (SPF/DKIM) en lugar de Mailpit.
- **BD:** respaldos diarios con `pg_dump` y prueba de restauración; `pg_stat_statements`.
- **Frontend:** assets con hash y `Cache-Control: immutable`; `index.html` sin caché; Brotli.
- **Docker:** límites de recursos, rotación de logs, imágenes etiquetadas por versión (healthchecks y usuario no root: hechos en la Fase 9).
- **Observabilidad:** `/up`, registro centralizado de errores, métricas p95 y alertas de 5xx.

---

## 4. Orden y dependencias

```text
Fase 1 ─► Fase 2 ─► Fase 3 ─► Fase 4 ─► Fase 4b ─► Fase 5 ─► Fase 7 ─► Fase 8
   └────► Fase 6 (tema y componentes, en paralelo) ─┘
```
