# 05 · Middleware

## Regla principal

**Solo se crean middleware necesarios y justificados.** Un middleware se justifica
únicamente si cumple **las tres** condiciones:

1. **Transversal:** se aplica a un grupo de rutas, no a una sola acción.
2. **De la petición, no del negocio:** decide algo sobre la petición (quién, desde
   dónde, en qué contexto), no sobre reglas del dominio (stock, estados, horarios).
3. **Sin equivalente nativo:** Laravel o Sanctum no lo resuelven ya con configuración.

Si falla una condición, la lógica va en: Policy (permisos), FormRequest (formato de
entrada), Service (reglas de negocio) o configuración (`bootstrap/app.php`,
`config/`).

## Middleware en uso

### Nativos (se configuran, no se crean)

| Middleware | Dónde | Para qué |
|------------|-------|----------|
| `HandleCors` | Global (por defecto) | CORS restringido a `FRONTEND_URL` (`config/cors.php`) |
| `statefulApi()` (Sanctum `EnsureFrontendRequestsAreStateful`) | Rutas `api` | Sesión por cookie + CSRF para la SPA |
| `auth:sanctum` | `auth` (logout, me), `app`, `cliente`, `plataforma` | Exigir sesión |
| `throttle:auth` | `/api/auth/*` | 5 intentos/min por IP + correo (login, registro, recuperación) |
| `throttle:api` | Resto de grupos | 60 peticiones/min por usuario o IP |
| `can:plataforma` | `/api/plataforma/*` | Gate que solo concede al Superadmin |

Los limitadores `auth` y `api` se definen en `AppServiceProvider` con
`RateLimiter::for()`.

### Propios (aprobados)

#### `ResolveEmpresa` — alias `empresa`

**Origen:** patrón multitenant de `saas-pedido-api`
(`PracticaU3/saas-pedido-api/main.py`): el tenant viaja en la URL
(`/api/{tenant_id}/pedidos`), se valida antes de operar y, si no existe, la respuesta
es `404`; los datos se buscan siempre **dentro** del tenant. Aquí ese paso se
centraliza en un middleware en lugar de repetirlo en cada endpoint.

**Justificación (3/3):** se aplica a todos los grupos con empresa (transversal);
establece el contexto de la petición (no es regla de negocio); Laravel no trae
multiempresa.

**Qué hace:**

| Grupo | Empresa actual | Si falla |
|-------|----------------|----------|
| `public`, `cliente/empresas/{empresa:slug}` | La del `slug` de la ruta | Inexistente o suspendida → `404` |
| `app` (personal) | `user.empresa_id`; cualquier `empresa_id` de la petición se ignora | Usuario sin empresa → `403`; empresa suspendida → `403` con `code: EMPRESA_SUSPENDIDA` |

Guarda la empresa en `App\Support\EmpresaActual` (singleton por petición) que usan el
scope global `EmpresaScope`, las Policies y los Services. No consulta nada más.

**Pruebas obligatorias:** slug inexistente → 404; empresa suspendida → 404/403;
personal de A no obtiene datos de B aunque envíe el slug o `empresa_id` de B.

## Descartados (con motivo)

| Candidato | Por qué no es middleware | Dónde se resuelve |
|-----------|--------------------------|-------------------|
| `EnsureWithinBusinessHours` | Regla de negocio de una sola operación (crear pedido) y depende de la configuración de la empresa | `HorarioService`, llamado por `PedidoService`; lanza `FueraDeHorarioException` → `403` |
| `EnsureUserIsActive` | Al desactivar un usuario se revocan sus sesiones y tokens; el login rechaza usuarios inactivos | `UserService::desactivar()` + `AuthService::login()` |
| `CheckRole` / `CheckPermission` | Duplica Gates/Policies y fomenta verificar el rol en lugar del permiso | Policies + `$this->authorize()` |
| `EnsurePlatformAdmin` | Existe `can:` nativo | `can:plataforma` |
| `ForceJsonResponse` | `bootstrap/app.php` ya renderiza JSON para `api/*` | `shouldRenderJsonWhen` |
| `Idempotency` | Solo aplica a crear pedido y pagar; la garantía real es un índice único | `PagoService` + `UNIQUE(idempotency_key)` |
| `SecurityHeaders` | En local no aporta; en producción lo hace el proxy inverso | Proxy (Caddy/Nginx) |

## Para proponer uno nuevo

Agregar una fila en "Propios (aprobados)" con: nombre, alias, justificación de las 3
condiciones, grupos donde se aplica y pruebas. Sin esa fila, el middleware no se
crea.
