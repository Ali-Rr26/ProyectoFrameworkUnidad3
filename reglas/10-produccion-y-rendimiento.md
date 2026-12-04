# 10 · Óptimo para producción y rendimiento

El sistema hoy se ejecuta solo en local, pero el código se escribe **listo para
producción**: pasar a producción debe ser cambiar configuración, no reescribir
código. Detalle de la infraestructura futura: `PLAN_IMPLEMENTACION.md` §3.

## Configuración

- Todo lo que cambia por entorno se lee de `.env` mediante `config/`; en el código se
  usa `config('...')`, **nunca** `env()` fuera de `config/` (rompe `config:cache`).
- `APP_DEBUG=false` y `LOG_LEVEL=warning` en producción; ningún comportamiento depende
  de `APP_DEBUG`.
- Nada de rutas, URLs ni puertos escritos en el código.

## Base de datos

- Sin consultas N+1: `with()` en listados; `preventLazyLoading()` activo fuera de
  producción.
- Paginación obligatoria en listados que crecen (máximo 100 por página).
- Índices para cada filtro y orden de los listados ([08](08-base-de-datos-3fn-orm.md)).
- Transacciones cortas: nada de correos, archivos ni llamadas externas dentro de
  `DB::transaction()`.
- Consultas de reportes con agregados en SQL (`sum`, `count`, `groupBy`), no en PHP.

## Trabajo en segundo plano

- Correos y notificaciones implementan `ShouldQueue` y se despachan `afterCommit`.
- Tareas periódicas (cancelar pedidos sin pago, inasistencias, cierre diario) en
  `routes/console.php` con el Scheduler; idempotentes y con `withoutOverlapping()`.
- Los jobs reciben IDs/UUIDs (no modelos completos con relaciones) e incluyen
  `empresa_id` para restaurar el contexto.

## Caché

- Solo con una mejora medida y una invalidación clara. Candidatos: permisos del
  usuario por petición, horario y configuración de la empresa.
- Claves con prefijo de empresa: `empresa:{id}:horario`.

## Seguridad lista para producción

- Sesión con cookies `HttpOnly`, `SameSite=Lax` y `Secure` en HTTPS (por `.env`).
- CORS y `SANCTUM_STATEFUL_DOMAINS` desde `.env`.
- Limitadores `auth` y `api` activos ([05](05-middleware.md)).
- Archivos subidos en almacenamiento privado, servidos por un endpoint autorizado;
  validación de tipo MIME y tamaño.
- Respuestas de error sin trazas, SQL ni rutas internas.

## Frontend

- Rutas por rol con `React.lazy` (código dividido).
- TanStack Query con `staleTime` adecuado; sin consultas repetidas en la misma vista.
- Imágenes con `loading="lazy"` y dimensiones fijas.
- `npm run build` sin advertencias; carga inicial objetivo < 200 KB gzip.
- Ninguna variable secreta en `VITE_*` (todo `VITE_*` es público).

## Docker

- Imágenes con versiones fijas; etapa `prod` en cada `Dockerfile` (multi-etapa,
  dependencias sin desarrollo, usuario no root).
- Healthchecks en los servicios; reconstruir uno no afecta a los demás.
- Migraciones como paso explícito; nunca automáticas al arrancar.
