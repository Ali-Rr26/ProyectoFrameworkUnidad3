# 03 · Backend Laravel

## Laravel primero

Antes de escribir código propio se usa la herramienta que Laravel ya trae. Una
solución casera para algo de esta tabla es un defecto.

| Necesidad | Herramienta de Laravel |
|-----------|------------------------|
| Estructura de la base, relaciones, datos iniciales | Migraciones, Eloquent, Seeders, Factories ([08](08-base-de-datos-3fn-orm.md)) |
| Validar entrada | FormRequest ([09](09-validaciones.md)) |
| Permisos | Gates y Policies |
| Forma de la respuesta JSON | API Resources |
| Autenticación de la SPA | Sanctum (cookie + CSRF) |
| Correos | Notifications / Mailables con `ShouldQueue` |
| Efectos secundarios entre dominios | Events y Listeners |
| Tareas en segundo plano | Queues (driver `database`) |
| Tareas periódicas | Scheduler (`routes/console.php`) |
| Límite de peticiones | `RateLimiter` + `throttle` |
| Archivos subidos | `Storage` (disco privado) |
| Transacciones y bloqueos | `DB::transaction()`, `lockForUpdate()` |
| Inyección de dependencias | Contenedor de servicios (constructor) |
| Generar clases | `php artisan make:*` (respeta convenciones y ubicaciones) |

## Estructura de carpetas

```text
app/
├── Enums/                 Estados, métodos de pago, permisos (backed enums string)
├── Events/ · Listeners/   Efectos secundarios entre dominios (PedidoConfirmado → correo, auditoría)
├── Exceptions/            Excepciones de dominio (TransicionNoPermitida, FueraDeHorario…)
├── Http/
│   ├── Controllers/
│   │   ├── Auth/          Login, logout, registro, perfil
│   │   ├── Public/        Catálogo y horario públicos por empresa
│   │   ├── App/           Zona autenticada de una empresa
│   │   └── Plataforma/    Zona del Superadmin
│   ├── Middleware/        Solo los aprobados en reglas/05
│   ├── Requests/<Dominio>/
│   └── Resources/
├── Models/
│   ├── Concerns/          Traits compartidos (BelongsToEmpresa)
│   └── Scopes/            EmpresaScope
├── Policies/
├── Services/<Dominio>/    PedidoService, ReservaService, HorarioService…
├── Notifications/         Correos (siempre ShouldQueue)
└── Support/               EmpresaActual (contexto de la petición)
```

Una carpeta se crea cuando llega su primer archivo.

## Nombres

| Elemento | Convención | Ejemplo |
|----------|-----------|---------|
| Modelo | Singular, PascalCase, español | `Pedido`, `PedidoItem` |
| Tabla | Plural, snake_case | `pedidos`, `pedido_items` |
| Controlador | `<Recurso>Controller`; invocable si hace una sola acción | `PedidoController`, `CambiarEstadoPedidoController` |
| FormRequest | `<Accion><Recurso>Request` | `StorePedidoRequest`, `CambiarEstadoPedidoRequest` |
| Resource | `<Modelo>Resource` | `PedidoResource` |
| Service | `<Dominio>Service` | `PedidoService` |
| Policy | `<Modelo>Policy` | `PedidoPolicy` |
| Enum | Singular | `EstadoPedido`, `Permiso` |
| Excepción | Describe el problema | `TransicionNoPermitidaException` |
| Método | Verbo en español para negocio, convenciones de Laravel para CRUD | `confirmar()`, `cancelar()`, `store()` |

## Controladores

- Delgados: autorizar (`$this->authorize()` o `Gate`), delegar al servicio, devolver
  un Resource. Si un método supera ~20 líneas, la lógica está en el lugar equivocado.
- Nunca usan `$request->all()`; usan `$request->validated()`.

## Validación

Cuatro capas, detalladas en [09 · Validaciones](09-validaciones.md):

- Toda entrada pasa por un FormRequest. Mensajes en español formal.
- Reglas que dependen del estado del negocio (stock, disponibilidad, horario,
  transición) van en el **Service** y lanzan excepciones de dominio.
- Las restricciones de la base son la última barrera; su violación se traduce a
  `409`, nunca llega como error SQL.

## Servicios y transacciones

- Toda operación con más de una escritura usa `DB::transaction()`.
- Recursos con concurrencia (stock, mesas) se bloquean con `lockForUpdate()` dentro de
  la transacción.
- Prohibido llamar a servicios externos o enviar correos **dentro** de una
  transacción: los correos se despachan con `afterCommit`.
- Las transiciones de estado siguen la tabla de la especificación §1.3, definida una
  sola vez en el enum (`EstadoPedido::puedeTransicionarA()`), y registran
  `historial_estados`.

## Autorización

- Permisos con Gates/Policies que consultan el permiso (`Permiso` enum), **nunca** el
  nombre del rol. Prohibido `if ($user->rol === 'admin')`.
- `Gate::before` concede todo al Superadmin.

## Errores

- Excepciones de dominio con `render()` que devuelve el formato estándar de
  [04](04-api-rest.md). Sin trazas ni SQL en respuestas.
- `Log::` sin contraseñas, tokens ni datos de tarjeta.

## Modelos

- `$fillable` explícito en todo modelo; nunca `$guarded = []`.
- Casts para enums, fechas, dinero (`decimal:2`) y booleanos.
- Eager loading (`with()`) en todo listado; `Model::preventLazyLoading()` activo fuera
  de producción.

## Estilo

- Laravel Pint (`composer lint`) y Larastan nivel 6 (`composer analyse`) sin errores.
- Tipos de retorno y de parámetros declarados en todo método.
