# 08 · Base de datos: PostgreSQL, 3FN y Eloquent ORM

## Normalización: tercera forma normal (obligatoria)

Todo modelo se diseña en **3FN**. Antes de crear o cambiar una tabla, se verifica:

| Forma | Pregunta de control | Ejemplo en este proyecto |
|-------|---------------------|--------------------------|
| **1FN** | ¿Cada columna guarda un solo valor atómico y no hay grupos repetidos? | Los productos de un pedido van en `pedido_items`, no en columnas `producto1`, `producto2` ni en un JSON |
| **2FN** | En tablas con clave compuesta, ¿cada columna depende de **toda** la clave? | En `reserva_mesa` (`reserva_id`, `mesa_id`) no se guarda `capacidad`: depende solo de la mesa |
| **3FN** | ¿Alguna columna depende de otra columna que no es clave? | `pedidos` no guarda `nombre_cliente` ni `email_cliente`: dependen de `user_id`. `productos` no guarda `nombre_categoria` |

### Desnormalizaciones permitidas (justificadas)

Solo estas, documentadas en la migración con un comentario:

| Columna | Motivo |
|---------|--------|
| `pedido_items.precio_unitario` | Precio **histórico**: el precio del producto cambia y el pedido debe conservar el que se cobró. No es redundancia, es otro hecho |
| `pedidos.total` | Importe cobrado y auditado; se calcula en el servicio dentro de la transacción y no se recalcula después |
| `empresa_id` en tablas hijas (`pedido_items`, `reserva_mesa`) | Necesario para las FK compuestas que impiden mezclar datos de empresas (especificación §1.8) |

Cualquier otra desnormalización requiere justificación medida (rendimiento) y
aprobación.

## Eloquent ORM y Artisan (obligatorio)

Toda la base de datos se gestiona con Laravel; **nunca** se crean tablas, datos ni
relaciones a mano en la base.

| Necesidad | Herramienta | Comando |
|-----------|-------------|---------|
| Crear tablas, columnas, índices, FK | Migraciones con Schema Builder | `php artisan make:migration create_pedidos_table` |
| Crear modelo con su migración, factory, seeder y policy | Generadores de Artisan | `php artisan make:model Pedido -mfs --policy` |
| Aplicar la estructura | Migraciones | `php artisan migrate` |
| Cargar datos iniciales y de prueba | Seeders + Factories | `php artisan db:seed` |
| Instalación limpia completa | Migraciones + seeders | `php artisan migrate --seed` |
| Reiniciar la base **local** | — | `php artisan migrate:fresh --seed` (solo local/pruebas, nunca con datos importantes) |
| Ver estado | — | `php artisan migrate:status` |

En Docker: anteponer `docker compose exec backend`.

### Migraciones

- Una migración por cambio lógico; nombres descriptivos.
- Claves foráneas con el Schema Builder:
  `$table->foreignId('categoria_id')->constrained()->restrictOnDelete();`
- Toda migración tiene `down()` que revierte exactamente `up()`.
- Una migración ya compartida no se edita: se crea una nueva.
- `DB::statement()` solo para lo que el Schema Builder no soporta (extensiones,
  `EXCLUDE`, FK compuestas, `CHECK`), comentado.

### Relaciones Eloquent

- Toda FK tiene su relación definida en **ambos** modelos (`belongsTo` / `hasMany`,
  `belongsToMany` con `->using()` cuando el pivote tiene datos).
- Tipos de retorno declarados: `public function items(): HasMany`.
- Consultas por relación (`$pedido->items()->...`), no por `where('pedido_id', ...)`.
- Eager loading (`with()`) en todo listado; `Model::preventLazyLoading()` activo fuera
  de producción para detectar N+1.

### Seeders y factories

- `DatabaseSeeder` coordina el orden: catálogos (roles, permisos) → empresas →
  usuarios → catálogo y mesas → configuración → pedidos y reservas.
- Seeders de catálogo **idempotentes** (`updateOrCreate`): se pueden ejecutar varias
  veces.
- Factories con estados (`->confirmado()`, `->deGrupoGrande()`) y relaciones
  (`Pedido::factory()->has(PedidoItem::factory()->count(3), 'items')`).
- Datos coherentes con las restricciones (un ítem usa un producto de la misma empresa).
- Al menos dos empresas para demostrar el aislamiento. Solo datos ficticios.

## Columnas estándar

| Columna | Tipo | Regla |
|---------|------|-------|
| `id` | `bigint` identidad | Solo para relaciones internas; **nunca** sale de la API |
| `uuid` | `uuid` único | Identificador público (`HasUuids`, `uniqueIds()` = `['uuid']`, `getRouteKeyName()` = `uuid`) |
| `empresa_id` | FK `NOT NULL` | En toda tabla que pertenece a una empresa |
| `created_at`, `updated_at` | `timestamptz` | `$table->timestampsTz()` |

Motivo del `uuid`: con IDs consecutivos, una empresa podría adivinar registros o
estimar el volumen de otra.

## Integridad en la base (tercera capa de validación)

- `NOT NULL` por defecto; nullable solo con motivo.
- Únicos compuestos por empresa: `UNIQUE (empresa_id, slug)`.
- FK compuestas `(empresa_id, x_id)` cuando un hijo referencia otra tabla de la
  misma empresa.
- `CHECK` para rangos (`precio > 0`, `stock >= 0`, `fin > inicio`) y para estados
  (`estado IN (...)` con los valores del enum PHP).
- Dinero `numeric(10,2)`; fechas `timestamptz` en UTC.
- `EXCLUDE USING gist` para impedir reservas solapadas de la misma mesa.

## Nombres

- Tablas en plural, `snake_case`, español sin tildes ni `ñ` (`pedidos`,
  `cierres_especiales`).
- FK `<tabla_singular>_id`; pivotes en singular y orden alfabético (`reserva_mesa`).

## Índices

- Toda FK lleva índice (PostgreSQL no lo crea solo).
- Índices compuestos según los filtros reales de los listados
  (`(empresa_id, estado, created_at)`); ninguno sin una consulta que lo use.

## Consultas

- Siempre Eloquent o Query Builder con parámetros; prohibido concatenar SQL con datos
  de entrada.
- `select()` de columnas necesarias en tablas anchas; agregados (`withCount`,
  `withSum`) en lugar de cargar colecciones para contar.
