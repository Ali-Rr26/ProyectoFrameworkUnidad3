# Reglas del proyecto — Plataforma Cafeterías

Reglas obligatorias para toda persona o agente que escriba código, configuración o
documentación en este repositorio. **Prevalecen sobre cualquier otra convención.**
Ante un conflicto entre una regla y la especificación, se detiene el trabajo y se
consulta al responsable del proyecto.

Las reglas dicen **cómo** construir; la especificación dice **qué**.

## Requisitos del proyecto → regla que los cumple

| Requisito del responsable / especificación | Regla |
|--------------------------------------------|-------|
| Laravel como backend, usando sus herramientas | [03 · Backend Laravel](03-backend-laravel.md) («Laravel primero») |
| ORM: migraciones, tablas, relaciones y seeders automáticos con `php artisan` | [08 · Base de datos, 3FN y ORM](08-base-de-datos-3fn-orm.md) |
| Base de datos en tercera forma normal | [08](08-base-de-datos-3fn-orm.md) («Normalización») |
| Validaciones (frontend y backend, backend como autoridad) | [09 · Validaciones](09-validaciones.md) |
| Respetar siempre la arquitectura | [02 · Arquitectura](02-arquitectura.md) |
| Bajo acoplamiento y alta cohesión | [01 · Principios y calidad](01-principios-y-calidad.md), [02](02-arquitectura.md) |
| Buenas prácticas (SOLID, DRY, KISS, YAGNI) | [01](01-principios-y-calidad.md) |
| Escalable y mantenible | [01](01-principios-y-calidad.md) |
| Óptimo para producción | [10 · Producción y rendimiento](10-produccion-y-rendimiento.md) |
| Paleta turquesa con buen contraste y modo oscuro | [07 · Interfaz, paleta y responsivo](07-interfaz-paleta-responsiva.md) |
| Sistema responsivo | [07](07-interfaz-paleta-responsiva.md) |
| Sin componentes redundantes | [01](01-principios-y-calidad.md), [06 · Frontend React](06-frontend-react.md) |
| Solo middleware necesarios y justificados | [05 · Middleware](05-middleware.md) |
| Multiempresa: ninguna empresa ve a otra | [02](02-arquitectura.md), [05](05-middleware.md), [08](08-base-de-datos-3fn-orm.md) |
| API REST con JSON | [04 · API REST](04-api-rest.md) |
| Docker: levantar y reconstruir todo o por separado | [10](10-produccion-y-rendimiento.md) y especificación §10 |
| Pruebas y calidad | [11 · Pruebas y cierre](11-pruebas-y-cierre.md) |

## Orden de lectura

Antes de cualquier tarea no trivial: `01` y `02`. Luego **solo** los del área de la
tarea, y siempre `11` antes de cerrarla.

| # | Archivo | Cuándo leerlo |
|---|---------|---------------|
| 01 | [Principios y calidad](01-principios-y-calidad.md) | Siempre |
| 02 | [Arquitectura](02-arquitectura.md) | Siempre |
| 03 | [Backend Laravel](03-backend-laravel.md) | Cambios en `backend/` |
| 04 | [API REST](04-api-rest.md) | Endpoints nuevos o modificados |
| 05 | [Middleware](05-middleware.md) | Rutas, autenticación, multiempresa |
| 06 | [Frontend React](06-frontend-react.md) | Cambios en `frontend/` |
| 07 | [Interfaz, paleta y responsivo](07-interfaz-paleta-responsiva.md) | Cualquier cambio visual |
| 08 | [Base de datos, 3FN y ORM](08-base-de-datos-3fn-orm.md) | Tablas, modelos, migraciones, seeders, consultas |
| 09 | [Validaciones](09-validaciones.md) | Formularios y endpoints que reciben datos |
| 10 | [Producción y rendimiento](10-produccion-y-rendimiento.md) | Consultas, colas, caché, configuración, Docker |
| 11 | [Pruebas y cierre](11-pruebas-y-cierre.md) | Antes de dar una tarea por terminada |

## Documentos relacionados

- Qué construir: [`especificaciones_fullstack_laravel_react_postgresql.md`](../especificaciones_fullstack_laravel_react_postgresql.md)
- En qué orden: [`PLAN_IMPLEMENTACION.md`](../PLAN_IMPLEMENTACION.md)
- Dónde está cada cosa: [`PROJECT_MAP.md`](../PROJECT_MAP.md)
- Avance verificado: [`REQUIREMENTS_CHECKLIST.md`](../REQUIREMENTS_CHECKLIST.md)
- Qué falta y por qué: [`ANALISIS_FUNCIONAL.md`](../ANALISIS_FUNCIONAL.md)
- Cómo ejecutar: [`README.md`](../README.md)

## Cambios a estas reglas

Una regla nueva o modificada se agrega en el archivo de su área, con su motivo en una
línea. No se crean archivos de reglas sueltos fuera de esta carpeta.
