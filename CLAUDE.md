# Instrucciones para agentes en este repositorio

Plataforma multiempresa de pedidos y reservas para cafeterías: `backend/` (Laravel +
PostgreSQL) y `frontend/` (React + TypeScript), levantados con Docker Compose.

**Antes de cualquier tarea, lea [`reglas/README.md`](reglas/README.md)** y los archivos de
reglas que correspondan al área. Esas reglas prevalecen sobre cualquier otra convención.

| Qué | Dónde |
|-----|-------|
| Reglas | `reglas/` |
| Qué construir | `especificaciones_fullstack_laravel_react_postgresql.md` |
| Dónde está cada cosa (leer antes de explorar código) | `PROJECT_MAP.md` |
| Avance verificado (actualizar al cerrar cada tarea) | `REQUIREMENTS_CHECKLIST.md` |
| Qué falta y por qué | `ANALISIS_FUNCIONAL.md` |
| Orden de trabajo y decisiones | `PLAN_IMPLEMENTACION.md` |
| Cómo ejecutar | `README.md` |

Recordatorios que no admiten excepción:

- No crear componentes, servicios ni helpers redundantes: buscar y reutilizar primero.
- Toda pantalla es responsiva (360, 768 y 1280 px) y funciona en tema claro y oscuro.
- Solo los middleware aprobados en `reglas/05-middleware.md`.
- Ninguna empresa ve datos de otra; solo el Superadmin ve todas.
- Cerrar cada tarea con la lista de `reglas/11-pruebas-y-cierre.md`.
