# 06 · Frontend React

## Estructura

```text
src/
├── components/
│   ├── ui/          Genéricos sin dominio: Button, Input, Modal, Table, Badge, EmptyState…
│   └── layout/      AppShell, Navbar, Sidebar, PageHeader
├── features/<dominio>/
│   ├── components/  Componentes del dominio (PedidoCard, EstadoPedidoBadge)
│   ├── hooks/       usePedidos, useCrearPedido (TanStack Query)
│   ├── schemas/     Esquemas Zod del dominio
│   └── types.ts
├── pages/           Una por ruta; solo compone
├── routes/          Definición de rutas y guards (RequireAuth, RequirePermission)
├── services/        api.ts (Axios) + <dominio>.service.ts
├── constants/       *.constants.ts
├── hooks/           Hooks transversales (useTheme, useMediaQuery)
├── context/         Proveedores globales (Auth, Theme)
└── utils/           Funciones puras (formatearMoneda, formatearFecha)
```

Una carpeta se crea con su primer archivo.

## Reutilización (regla explícita del responsable)

1. Antes de crear un componente, revisar `src/components/ui/index.ts` y la carpeta
   `features/<dominio>/components` correspondiente.
2. Si existe uno que hace casi lo mismo, se extiende con props (`variant`, `size`…).
   **Prohibido** crear `ButtonPrimary`, `BotonGuardar`, `PedidoCard2` o copias.
3. Un componente usado por dos dominios se mueve a `components/ui/` (si no tiene
   dominio) y se elimina el original.
4. Todo componente de `components/ui/` se exporta desde `components/ui/index.ts`.
5. Variantes visuales con un mapa de clases dentro del componente, no con
   componentes nuevos.

## Nombres

| Elemento | Convención | Ejemplo |
|----------|-----------|---------|
| Componente | PascalCase, archivo igual | `PedidoCard.tsx` |
| Hook | `use` + acción | `usePedidos.ts` |
| Servicio | `<dominio>.service.ts`, funciones verbo | `pedidos.service.ts` → `listarPedidos()` |
| Constantes | `<tema>.constants.ts`, `UPPER_SNAKE_CASE` | `ROUTES`, `QUERY_KEYS`, `PERMISOS` |
| Tipos | PascalCase, sin prefijo `I` | `Pedido`, `EstadoPedido` |
| Prueba | junto al archivo, `.test.tsx` | `PedidoCard.test.tsx` |

## Datos del servidor

- Todo dato de la API pasa por TanStack Query (`useQuery`/`useMutation`) en un hook.
- Claves de consulta en `QUERY_KEYS` (`constants/query-keys.constants.ts`); nunca
  arreglos literales repetidos.
- Tras una mutación, se invalidan las claves afectadas.
- Prohibido guardar datos del servidor en `useState`/contexto como copia.

## Formularios

- React Hook Form + Zod (`zodResolver`). El esquema vive en `features/<dominio>/schemas`.
- Errores `422` de Laravel se asignan a los campos con `setError`.
- Botón de envío deshabilitado mientras el formulario es inválido o se envía.

## Errores

- Mostrar el `message` de la respuesta de error estándar; si no existe, un texto de
  respaldo de `constants/messages.constants.ts`. Nunca mostrar `error.message` de
  Axios (texto técnico).

## Autorización en la interfaz

- `useCan(permiso)` y `<RequirePermission>` solo ocultan/redirigen; la seguridad está
  en el backend.
- Toda ruta privada está bajo `<RequireAuth>`; las de personal, además bajo
  `<RequirePermission>`.
- Las páginas de cada rol se cargan con `React.lazy`.

## TypeScript y estilo

- `strict` activo; prohibido `any` (usar `unknown` y estrechar).
- `import type` para tipos.
- ESLint + Prettier sin errores (`npm run lint`, `npm run format:check`).
