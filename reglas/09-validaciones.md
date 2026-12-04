# 09 · Validaciones

La especificación (§4.5, §5.5) exige validar en frontend y backend, con el backend como
autoridad. Cada dato se valida en **cuatro capas**, cada una con una responsabilidad
distinta. Ninguna capa reemplaza a otra.

| # | Capa | Dónde | Qué valida | Si falla |
|---|------|-------|------------|----------|
| 1 | Formulario | Frontend: esquema Zod + React Hook Form | Formato para guiar al usuario: obligatorios, longitudes, formatos, rangos simples | Mensaje bajo el campo; envío deshabilitado |
| 2 | Entrada | Backend: **FormRequest** | Forma y formato de **todo** dato recibido, existencia de referencias **dentro de la empresa** | `422` con `errors` por campo |
| 3 | Negocio | Backend: **Service** | Estado del sistema: stock, disponibilidad de mesa, horario, transición de estado permitida, límites de la empresa | Excepción de dominio → `403` / `409` con `code` |
| 4 | Integridad | PostgreSQL: restricciones | `NOT NULL`, `UNIQUE`, FK, `CHECK`, `EXCLUDE` | Excepción capturada en el servicio → `409`; nunca llega un error SQL al cliente |

## Reglas

- **El backend nunca confía en el cliente.** La capa 2 repite las validaciones de la
  capa 1, porque la API también puede recibir llamadas que no vienen del formulario.
- **No duplicar reglas de negocio en el frontend.** El frontend valida formato; no
  decide si hay stock, si la mesa está libre o si un estado puede cambiar: eso lo
  responde la API.
- **Valores calculados siempre en el servidor:** total del pedido, precios, empresa,
  usuario, estado inicial. Si llegan en la petición, se ignoran.
- **Referencias acotadas a la empresa:** `exists` siempre con la empresa actual:
  `Rule::exists('productos', 'uuid')->where('empresa_id', $empresaId)`.
- **Mensajes:** en español formal, específicos y accionables («La cantidad debe ser al
  menos 1.»), definidos en el FormRequest (`messages()` y `attributes()`) o en
  `lang/es/validation.php`.
- **Coherencia de reglas de formato:** las longitudes y formatos de la capa 1 coinciden
  con las de la capa 2 y con la columna de la base (por ejemplo, `nombre` máximo 120
  en Zod, en el FormRequest y `string(120)` en la migración).
- **Errores 422 en el formulario:** el frontend asigna cada error de Laravel a su campo
  con `setError`; los errores sin campo se muestran como mensaje general.
- **Formularios:** campos obligatorios marcados con `*`; el botón de guardar se
  deshabilita mientras el formulario es inválido o se está enviando (evita envíos
  dobles).
- **Operaciones sensibles a duplicados** (crear pedido, pagar): además del botón
  deshabilitado, clave de idempotencia validada en el servicio y protegida por índice
  único.

## Ejemplo: crear pedido

| Capa | Validación |
|------|------------|
| 1 · Zod | al menos un ítem; cantidad entero ≥ 1; notas ≤ 500 caracteres; método de pago en la lista |
| 2 · `StorePedidoRequest` | lo mismo + cada `producto_uuid` existe en **esta** empresa |
| 3 · `PedidoService` | empresa abierta (`HorarioService`); producto disponible; stock suficiente con `lockForUpdate`; total calculado |
| 4 · PostgreSQL | `CHECK (cantidad > 0)`, `CHECK (stock >= 0)`, FK compuesta producto-empresa |
