# ANÁLISIS FUNCIONAL — Plataforma Cafeterías al cierre de la Fase 4

> Informe de brecha: qué le falta al sistema para operar **varias cafeterías reales**
> (pedidos, pagos y reservas aislados por empresa), según la especificación.
>
> Contrastado con el código al 2026-12-04. El detalle de cada requisito está en la
> especificación (§ indicada); el orden, en `PLAN_IMPLEMENTACION.md`; el avance, en
> `REQUIREMENTS_CHECKLIST.md`.

---

## 1. Resumen ejecutivo

El sistema tiene una **base técnica completa y verificada**: Laravel 13 y React 19
corriendo en Docker, cada uno levantable y reconstruible por separado, base PostgreSQL
con la extensión para impedir reservas solapadas, colas y correo local listos, y
herramientas de calidad (pruebas, lint, análisis estático) en verde.

**Como negocio, todavía no opera:** no existen empresas, usuarios con rol, catálogo,
pedidos, pagos ni reservas. Todo el valor funcional está por construir, y el orden
importa: **sin multiempresa y roles (Fase 2) ninguna otra funcionalidad puede
construirse de forma segura**, porque cada tabla y cada endpoint depende de saber a qué
empresa pertenece y quién lo usa.

**Respuestas rápidas:**

| ¿Ya se puede…? | Respuesta | Qué falta |
|---|---|---|
| Registrar una cafetería (empresa) | 🟡 API lista (Superadmin) | Pantallas (Fase 7) |
| Iniciar sesión con un rol | 🟡 API lista (Sanctum SPA, 5 roles, matriz §4.9.4) | Pantallas de login y registro (Fase 7) |
| Ver el catálogo de una cafetería | 🟡 API pública lista | Pantallas (Fases 6–7) |
| Saber si la cafetería está abierta | 🟡 API lista (`estado` con próxima apertura) | Indicador en la interfaz (Fase 6) |
| Hacer y pagar un pedido | 🟡 API lista (tarjeta simulada, transferencia, efectivo) | Carrito, checkout y tablero (Fase 7) |
| Reservar una mesa | ❌ | Mesas, reservas, restricción de solapamiento (Fases 3 y 5) |
| Recibir correos | 🟡 Infraestructura lista (cola + Mailpit) | Notificaciones de cada evento (Fases 2, 4, 5) |
| Ver reportes | ❌ | Agregaciones por empresa y globales (Fase 8) |
| Usar la app en el celular y en modo oscuro | 🟡 Tailwind y paleta base | Tokens semánticos, tema, componentes responsivos (Fase 6) |
| Levantar todo con Docker | ✅ | — |

---

## 2. Lo que SÍ existe

- Docker Compose con `db`, `backend`, `queue`, `scheduler`, `frontend` y `mailpit`; healthchecks; reconstrucción independiente verificada.
- Laravel 13 solo API, Sanctum instalado, CORS restringido con credenciales, errores JSON en `api/*`.
- `GET /api/health` con verificación de base (503 si cae) y prueba automatizada.
- PostgreSQL 17 con `btree_gist`; base de pruebas separada creada automáticamente.
- React con TanStack Query, cliente Axios preparado para Sanctum (cookies + XSRF), proxy de Vite al mismo origen.
- Página de estado del sistema con estados de carga, error (reintentar) y contenido.
- Paleta turquesa como tokens de Tailwind; contrastes medidos (`reglas/07`).
- Reglas del proyecto, especificación y plan completos.

---

## 3. Funcionalidades faltantes por dominio

Cada bloque indica **Backend**, **Frontend**, **Datos** y la prioridad.

### 3.1 Multiempresa (tenants) — ✅ Backend completo (Fase 2)

Sin este bloque, cualquier tabla de negocio se crearía sin aislamiento y habría que
rehacerla.

| Capa | Falta implementar |
|---|---|
| Backend | `EmpresaActual`, `EmpresaScope`, trait `BelongsToEmpresa`, middleware `ResolveEmpresa`; área `/api/plataforma/empresas` (alta con primer Administrador en transacción, suspender, reactivar). |
| Frontend | Pantallas del Superadmin: listado y formulario de empresas. Selector de cafetería para el visitante (`/e/{slug}`). |
| Datos | `empresas` (`uuid`, `slug` y `ruc` únicos, `zona_horaria`, `activa`), `configuraciones`. |

> **Regla de negocio:** ninguna empresa ve datos de otra; solo el Superadmin ve todas
> (§1.8). Toda funcionalidad posterior incluye una prueba de aislamiento A ↔ B.

### 3.2 Usuarios, roles y permisos — ✅ Backend completo (Fase 2); falta perfil propio y frontend

| Capa | Falta implementar |
|---|---|
| Backend | Login/logout/registro con Sanctum SPA, `GET /api/auth/me` con permisos, enum `Permiso`, Gates y Policies, limitadores, gestión de personal con las reglas §4.9.5, recuperación de contraseña. |
| Frontend | Login, registro, `AuthProvider`, guards por permiso, inicio por rol, gestión de personal. |
| Datos | `roles`, `permissions`, `permission_role`; `users` con `uuid`, `role_id`, `empresa_id` (obligatorio para el personal), `is_active`; `audit_logs`. |

> **Regla de negocio:** el registro público siempre crea Clientes; nadie se asigna un
> rol igual o superior al propio; el último Superadmin no se puede desactivar.

### 3.3 Catálogo y mesas — ✅ Backend completo (Fase 3)

| Capa | Falta implementar |
|---|---|
| Backend | CRUD de categorías, productos y mesas (Administrador); disponibilidad y bloqueos (Supervisor); catálogo público por `slug`; subida de imágenes. |
| Frontend | Catálogo público responsivo; administración de productos y mesas. |
| Datos | `categorias`, `productos` (`precio numeric(10,2)`, `stock` nullable, `disponible`), `mesas` (`capacidad`, `zona`). Únicos compuestos por empresa. |

### 3.4 Horario de atención — ✅ Backend completo (Fase 3); usado en pedidos (Fase 4), falta en reservas

| Capa | Falta implementar |
|---|---|
| Backend | `HorarioService` (abierto, próximo horario, franja válida) usado por pedidos y reservas; configuración por empresa. |
| Frontend | Indicador «Abierto / Cerrado — abre a las 08:00»; pedir deshabilitado fuera de horario; editor de horario. |
| Datos | `horarios_atencion` por día, `cierres_especiales`. |

> **Regla de negocio:** pedidos hasta 18:30 (corte de 30 min antes de las 19:00);
> reservas deben terminar a las 19:00; el personal no está restringido (§1.4).

### 3.5 Pedidos — ✅ Backend completo (Fase 4)

| Capa | Falta implementar |
|---|---|
| Backend | ✅ `PedidoService` (transiciones §1.3, stock con bloqueo, total en servidor, historial, devolución de stock) y `pedidos:cancelar-vencidos`. |
| Frontend | Carrito y checkout (Cliente); tablero por estados (Operador); excepciones (Supervisor); línea de tiempo. |
| Datos | `pedidos`, `pedido_items` (`precio_unitario` histórico; FK compuestas), `historial_estados`. |

> **Regla de negocio:** cancelar devuelve el stock y, si estaba pagado, genera
> reembolso; es el espejo transaccional de crear el pedido.

### 3.6 Pagos — ✅ Backend completo (Fase 4)

| Capa | Falta implementar |
|---|---|
| Backend | ✅ `PasarelaPago` + `PasarelaSimulada`; transferencia con comprobante privado; efectivo al entregar; reembolso al cancelar/anular (`por_reembolsar` → confirmado por pasarela o Supervisor con `pagos.reembolsar`); transferencia en revisión de un pedido cancelado se verifica antes de reembolsar; `Idempotency-Key`. |
| Frontend | Selección de método, formulario de tarjeta de prueba, subida de comprobante, verificación de pagos (Operador). |
| Datos | `pagos` (`metodo`, `estado`, `monto`, `referencia`, `ultimos4`, `idempotency_key` único). Nunca datos completos de tarjeta. |

### 3.7 Reservas — 🟠 ALTO

| Capa | Falta implementar |
|---|---|
| Backend | `ReservaService`: disponibilidad por franja, asignación de mesas, aprobación de grupos grandes, check-in, inasistencia automática. |
| Frontend | Nueva reserva (fecha, hora, personas), mis reservas, reservas del día (Operador), aprobación (Supervisor). |
| Datos | `reservas`, `reserva_mesa` con `tstzrange` y `EXCLUDE USING gist`. |

> **Regla de negocio:** dos reservas simultáneas nunca obtienen la misma mesa; lo
> garantiza la base aunque falle la aplicación.

### 3.8 Notificaciones por correo — 🟠 ALTO

| Capa | Falta implementar |
|---|---|
| Backend | Notifications `ShouldQueue` para los eventos de §1.6, disparadas por listeners `afterCommit`; plantillas con la paleta. |
| Frontend | — |
| Datos | Tablas `jobs` ya creadas. |

### 3.9 Interfaz común, tema y responsivo — 🟠 ALTO

| Capa | Falta implementar |
|---|---|
| Frontend | Tokens semánticos claro/oscuro, `useTheme`, componentes `ui/` reutilizables (tabla que pasa a tarjetas en móvil), layouts, estados de vista. |

### 3.10 Reportes y auditoría — 🟡 MEDIO

| Capa | Falta implementar |
|---|---|
| Backend | Ventas por día, productos más vendidos, ocupación, inasistencias (por empresa); métricas globales (Superadmin); exportación CSV; consulta de auditoría. |
| Frontend | Panel del Administrador y resumen de turno del Supervisor. |
| Datos | Agregaciones SQL sobre pedidos, pagos y reservas; índices por `(empresa_id, created_at)`. |

---

## 4. Matriz: funcionalidad → fase

| Funcionalidad | Backend | Frontend | Prioridad |
|---|---|---|---|
| Infraestructura Docker y calidad | Fase 1 ✅ | Fase 1 ✅ | ✅ |
| Multiempresa + roles + autenticación | Fase 2 ✅ | Fase 7 | 🔴 |
| Catálogo, mesas, horario | Fase 3 ✅ | Fases 6–7 | 🔴 |
| Pedidos y pagos | Fase 4 ✅ | Fase 7 | 🔴 |
| Reservas | Fase 5 | Fase 7 | 🟠 |
| Correos | Fases 2, 4, 5 | — | 🟠 |
| Tema, modo oscuro, componentes responsivos | — | Fase 6 | 🟠 |
| Reportes y auditoría | Fase 8 | Fase 8 | 🟡 |
| Pedido anticipado, PDF, notificaciones en app, recordatorio | Opcional | Opcional | ⚪ |
| Pasarela real, despliegue, facturación electrónica, delivery | Fuera de alcance | — | ⚪ |

---

## 5. Orden de implementación sugerido

1. **Multiempresa + roles + autenticación (Fase 2):** todo lo demás depende de saber
   empresa y usuario.
2. **Catálogo, mesas y horario (Fase 3):** sin qué vender ni cuándo, no hay pedidos.
3. **Pedidos y pagos (Fase 4):** el flujo que genera ingresos.
4. **Reservas (Fase 5):** segundo flujo, reutiliza horario y mesas.
5. **Frontend por rol (Fase 7)** sobre la base visual de la Fase 6 (avanzable en paralelo).
6. **Reportes y cierre (Fase 8).**

Con los pasos 1–4, el sistema ya **vende, cobra y reserva de forma aislada por
empresa**: es una plataforma mínima funcional real.

---

## 6. Riesgos y deuda técnica conocida

- **Valores por defecto sin confirmar** (límite de grupo, duración de reserva, plazos de
  cancelación): están parametrizados por empresa, así que cambiarlos no requiere código.
- **TypeScript fijado en 6.0** hasta que `typescript-eslint` soporte la versión 7.
- **`php artisan serve` en desarrollo:** suficiente en local; producción usa la etapa
  `prod` con PHP-FPM.
- **`composer install` en cada arranque del backend:** añade segundos al inicio a
  cambio de mantener `vendor/` sincronizado.
- ~~**Modelo `User` y seeders por defecto**~~ resuelto en la Fase 2.
- **Pruebas sobre la base de desarrollo (corregido):** Docker define `DB_DATABASE` como
  variable del proceso y Laravel la leía antes que `phpunit.xml`; ahora se fuerza también
  en `$_SERVER`. Si la base de desarrollo quedó vacía, ejecutar `migrate:fresh --seed`.
- **`usuarios.ver` de Operador/Supervisor y perfil propio:** pendientes (Fases 4–5 y 7).
- **Imágenes y límite `api` (60/min por IP):** cada imagen del catálogo cuenta para el límite;
  con páginas de 20 productos y caché inmutable del navegador es suficiente, pero si el
  catálogo público crece conviene un limitador propio para imágenes.
- **Cancelación del cliente ampliada:** la spec (§1.3) solo la permitía en `pendiente`; se
  amplió a `confirmado` (antes de preparar), como las apps reales, porque con tarjeta el
  pedido se confirma al instante y el cliente nunca habría podido cancelar.
- **Entrega a domicilio y recargo por envío:** implementado (Fase 4b.2). Pendiente como
  mejora: reembolso parcial sin el envío cuando la entrega falla por el cliente y tarifa
  por distancia.
- **Eliminar mesas con reservas:** resuelto en la Fase 5: responde 409 y se pide desactivarla.
- ~~**Sin control de versiones**~~ resuelto: repositorio git inicializado (2026-12-04).
