# 04 · API REST

## Grupos de rutas

Toda ruta pertenece a **uno** de estos grupos. Una ruta fuera de ellos es un defecto.

| Prefijo | Uso | Middleware del grupo |
|---------|-----|----------------------|
| `/api/auth/*` | Login, logout, registro, recuperación de contraseña, `me` | `throttle:auth` (+ `auth:sanctum` en logout y `me`) |
| `/api/public/empresas/{empresa:slug}/*` | Catálogo, horario y disponibilidad sin sesión | `empresa`, `throttle:api` |
| `/api/public/empresas` | Listado de empresas activas | `throttle:api` |
| `/api/app/*` | Zona autenticada del personal de una empresa | `auth:sanctum`, `empresa`, `throttle:api` |
| `/api/cliente/*` | Zona autenticada del Cliente (sus pedidos y reservas en todas las empresas) | `auth:sanctum`, `throttle:api` |
| `/api/cliente/empresas/{empresa:slug}/*` | Crear pedidos y reservas en una empresa | `auth:sanctum`, `empresa`, `throttle:api` |
| `/api/plataforma/*` | Superadmin: empresas y reportes globales | `auth:sanctum`, `can:plataforma`, `throttle:api` |
| `/api/health` | Estado del servicio | — |

Los permisos de cada acción se verifican en la Policy, no en el grupo.

## Recursos y verbos

- Recursos en plural y en español: `/pedidos`, `/reservas`, `/productos`.
- `GET` lista/detalle, `POST` crea, `PATCH` modifica parcialmente, `DELETE` elimina o
  desactiva. Las transiciones de estado son acciones explícitas:
  `POST /api/app/pedidos/{pedido}/confirmar`, no `PATCH estado=...`.
- Identificador público: el `uuid` del registro (ver [08](08-base-de-datos-3fn-orm.md)). El
  `id` numérico **nunca** sale de la API.

## Códigos HTTP

| Código | Cuándo |
|--------|--------|
| 200 / 201 / 204 | Éxito / creado / sin contenido |
| 401 | Sin sesión |
| 403 | Con sesión, sin permiso, o fuera del horario de atención |
| 404 | No existe **o pertenece a otra empresa / a otro cliente** |
| 409 | Transición de estado no permitida, mesa ya reservada, stock agotado |
| 419 | CSRF vencido (Sanctum) |
| 422 | Datos inválidos |
| 429 | Límite de peticiones |
| 500 | Error inesperado (mensaje genérico) |

## Formato de respuesta

Éxito: el Resource (Laravel envuelve en `data`). Listas paginadas incluyen `meta` y
`links` estándar de Laravel.

Error (único para toda la API):

```json
{
  "message": "El pedido no puede pasar de «entregado» a «en preparación».",
  "code": "TRANSICION_NO_PERMITIDA",
  "errors": { "campo": ["mensaje"] }
}
```

- `message`: para mostrar al usuario, en español formal.
- `code`: constante estable en MAYÚSCULAS para que el frontend decida (definida en un
  enum del backend y espejada en `src/constants/api-errors.constants.ts`).
- `errors`: solo en `422`.

## Colecciones

- Paginación obligatoria en listados que pueden crecer: `?page=1&per_page=20`
  (máximo 100).
- Filtros con nombres explícitos (`?estado=pendiente&desde=2026-12-01`); orden con
  `?orden=-created_at`.

## Fechas y dinero

- Fechas en ISO 8601 con zona (`2026-12-04T18:30:00-05:00`); la BD guarda UTC.
- Dinero como string decimal (`"12.50"`), nunca como float.
