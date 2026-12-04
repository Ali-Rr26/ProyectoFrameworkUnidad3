# 11 · Pruebas y cierre de tareas

## Qué se prueba

### Backend (PHPUnit, base `cafeterias_test` en PostgreSQL)

Por cada endpoint nuevo o modificado:

- Caso exitoso.
- `401` sin sesión, `403` sin permiso, `404` recurso de otra empresa u otro cliente.
- `422` con datos inválidos (capa 2 de [09](09-validaciones.md)).
- Cada transición de estado con un rol permitido y uno no permitido.

Además: reglas de negocio del servicio (capa 3), restricciones de la base (capa 4),
rollback de transacciones, concurrencia (stock, mesas), aislamiento entre dos
empresas, y que `php artisan migrate:fresh --seed` funciona desde cero.

### Frontend (Vitest + Testing Library)

- Componentes comunes: variantes y accesibilidad (roles, etiquetas).
- Formularios: validación Zod, botón deshabilitado, errores `422` en su campo.
- Vistas de datos: cargando, vacío, error y contenido.
- Rutas protegidas y elementos ocultos según permisos.
- Tema: aplicación de la clase `dark` y persistencia.

Las pruebas buscan por lo que ve el usuario (`getByRole`, `getByLabelText`).

## Definición de terminado

- [ ] Cumple la sección de la especificación correspondiente.
- [ ] Respeta las capas ([02](02-arquitectura.md)), bajo acoplamiento y alta cohesión
      ([01](01-principios-y-calidad.md)).
- [ ] Sin componentes, servicios, helpers ni constantes duplicados.
- [ ] Tablas en 3FN o desnormalización justificada; estructura y datos creados con
      migraciones y seeders de Artisan ([08](08-base-de-datos-3fn-orm.md)).
- [ ] Validación en las cuatro capas ([09](09-validaciones.md)).
- [ ] Sin middleware fuera de [05](05-middleware.md).
- [ ] Listo para producción: sin `env()` fuera de `config/`, sin N+1, listados
      paginados, correos en cola ([10](10-produccion-y-rendimiento.md)).
- [ ] Pantallas revisadas a 360, 768 y 1280 px, en tema claro y oscuro, con contraste
      AA ([07](07-interfaz-paleta-responsiva.md)).
- [ ] Pruebas nuevas escritas; todas en verde.
- [ ] Sin código muerto, `console.log`, `dd()` ni imports sin uso.
- [ ] Textos en español formal (usted).
- [ ] Revisión de código sobre todo el cambio; cada hallazgo corregido o justificado.
- [ ] `REQUIREMENTS_CHECKLIST.md` marcado y `PROJECT_MAP.md` al día; especificación,
      plan y README actualizados si algo cambió.

## Comandos de verificación

```bash
# Backend
docker compose exec backend php artisan migrate:fresh --seed --env=testing   # base de pruebas
docker compose exec backend php artisan test
docker compose exec backend composer lint
docker compose exec backend composer analyse

# Frontend
docker compose exec frontend npm test
docker compose exec frontend npm run lint
docker compose exec frontend npm run typecheck
docker compose exec frontend npm run format:check
docker compose exec frontend npm run build
```

## Informe de cierre (en la respuesta, no en un archivo)

Qué se hizo, resultado de cada comando, hallazgos de la revisión y cómo se
resolvieron, y qué quedó pendiente.
