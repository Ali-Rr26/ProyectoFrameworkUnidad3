# 02 · Arquitectura

## Visión general

```text
React (frontend/)  ──HTTP JSON──►  Laravel API (backend/)  ──Eloquent──►  PostgreSQL
  presentación                      reglas de negocio                    integridad
  experiencia de usuario            autorización y empresa               restricciones
```

- Dos aplicaciones **independientes**: cada una se construye, prueba y levanta por
  separado. Ninguna importa código de la otra; el único contrato es la API REST.
- La lógica de negocio vive **solo** en el backend. El frontend valida para mejorar la
  experiencia, nunca para proteger datos.

## Backend: capas y dirección de dependencias

```text
Route ─► Middleware ─► Controller ─► FormRequest (validación)
                          │
                          ├─► Policy (¿puede este usuario?)
                          ├─► Service (¿es válida la operación? transacción)
                          │       └─► Model (Eloquent) ─► BD
                          └─► Resource (forma de la respuesta)
```

| Capa | Responsabilidad | Prohibido |
|------|-----------------|-----------|
| Middleware | Preocupaciones transversales de la petición | Reglas de negocio (ver [05](05-middleware.md)) |
| Controller | Recibir, autorizar, delegar y responder | Consultas complejas, transacciones, reglas de negocio |
| FormRequest | Forma y formato de los datos de entrada | Consultar estado del negocio para decidir |
| Policy | Permiso + pertenencia a la empresa + propiedad | Cambiar datos |
| Service | Reglas de negocio, transiciones de estado, transacciones, eventos | Acceder a `request()` o devolver respuestas HTTP |
| Model | Relaciones, casts, scopes | Lógica de negocio de varios modelos |
| Resource | Seleccionar y nombrar campos de salida | Lógica de negocio |

Una capa solo llama a las de su derecha/abajo. Un Service nunca llama a un
Controller; un Model nunca llama a un Service.

## Frontend: capas

```text
pages/ (ruta) ─► features/<dominio>/components ─► components/ui (genéricos)
                         │
                         └─► features/<dominio>/hooks (TanStack Query)
                                   └─► services/<dominio>.service.ts ─► services/api.ts (Axios)
```

- `components/ui/` no conoce el dominio (no importa nada de `features/`).
- Un componente nunca llama a Axios directamente: usa un hook que usa un servicio.
- Una página compone; no contiene lógica de datos.

Detalle: [06 · Frontend React](06-frontend-react.md).

## Multiempresa (aislamiento obligatorio)

Resumen de la especificación §1.8 aplicado al código:

1. Toda tabla del negocio tiene `empresa_id`; todo modelo del negocio usa el trait
   `BelongsToEmpresa` (scope global + asignación automática).
2. La empresa actual la determina **solo** el middleware `ResolveEmpresa`
   ([05](05-middleware.md)); ningún controlador ni servicio lee `empresa_id` del cuerpo
   de la petición.
3. Cada Policy verifica que el recurso pertenece a la empresa actual. Recurso de otra
   empresa → `404`.
4. `withoutGlobalScope(EmpresaScope::class)` solo en código del área de plataforma
   (Superadmin) y con un comentario que lo justifique.
5. Toda funcionalidad nueva incluye una prueba de aislamiento entre dos empresas.

## Estructura del repositorio

```text
/
├── backend/            API Laravel
├── frontend/           SPA React
├── docker/             Configuración compartida de Docker (imagen e init de PostgreSQL)
├── reglas/             Estas reglas
├── compose.yaml        Despliegue endurecido (por defecto)
├── compose.dev.yaml    Desarrollo local
├── especificaciones_…md, PLAN_IMPLEMENTACION.md, README.md
```

No se crean carpetas vacías ni capas "por si acaso".
