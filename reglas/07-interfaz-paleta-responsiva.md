# 07 · Interfaz: paleta turquesa, contraste y diseño responsivo

## Paleta y tokens

- Los colores se usan **solo** como tokens de Tailwind definidos en `src/index.css`
  (especificación §5.7 y §5.8). **Prohibido** escribir hexadecimales en componentes
  (`bg-[#20b2aa]`).
- Las superficies y textos usan tokens semánticos (`background`, `surface`, `text`,
  `text-muted`, `border`, `border-input`) que cambian con el tema; no se repiten clases
  `dark:` en cada componente.

## Contraste (WCAG AA, medido)

Mínimos: **4.5:1** texto normal, **3:1** texto grande (≥ 24 px o ≥ 19 px en negrita),
bordes de campos de formulario, íconos y anillos de foco.

| Combinación | Contraste | Uso permitido |
|-------------|-----------|---------------|
| Blanco sobre `primary` `#20b2aa` | **2.62** ❌ | **Prohibido** para texto |
| `#042f2e` sobre `primary` `#20b2aa` | 5.52 ✅ | Botón primario en modo claro |
| Blanco sobre `primary-hover` `#008080` | 4.77 ✅ | Botón primario con texto blanco |
| Blanco sobre `primary-deep` `#005954` | 8.21 ✅ | Encabezados, gradientes |
| `primary` `#20b2aa` como texto sobre blanco | **2.62** ❌ | **Prohibido** (el proyecto de referencia lo usa; aquí no) |
| `primary-hover` `#008080` como texto sobre `background` claro | 4.56 ✅ | Enlaces y texto de marca en modo claro |
| `text` `#1e293b` sobre `background` claro | 13.98 ✅ | Texto principal |
| `text-muted` `#64748b` sobre `surface` blanco | 4.76 ✅ | Texto secundario |
| `border-input` `#64748b` sobre blanco | 4.76 ✅ | Borde de campos (modo claro) |
| `slate-400` `#94a3b8` sobre blanco | 2.56 ❌ | No usar para bordes de campos ni texto |
| `text` `#e2f1f0` sobre `background` oscuro `#0a1a1a` | 15.37 ✅ | Texto principal oscuro |
| `text-muted` `#94b8b5` sobre `surface` oscuro `#102626` | 7.37 ✅ | Texto secundario oscuro |
| `primary` `#20b2aa` sobre `background` oscuro | 6.81 ✅ | Marca en modo oscuro |
| `link` `#5dc1b9` sobre `surface` oscuro | 7.38 ✅ | Enlaces modo oscuro |
| `ring` `#40d9d8` sobre `surface` oscuro | 9.14 ✅ | Foco modo oscuro |
| `#042f2e` sobre `primary-hover` oscuro `#40d9d8` | 8.36 ✅ | Botón primario en hover (oscuro) |
| `border-input` `#5b8a86` sobre `surface` oscuro | 4.09 ✅ | Borde de campos (modo oscuro) |
| `info` `#0369a1` (sky-700) sobre blanco | 5.93 ✅ | Texto informativo (claro) |
| `info` `#38bdf8` (sky-400) sobre `surface` oscuro | 7.39 ✅ | Texto informativo (oscuro) |
| `link` `#008080` sobre `surface-alt` `#f1f5f9` | **4.36** ❌ | No usar texto de marca sobre `surface-alt`; ítem activo del menú usa `text` + borde `primary` |
| `link` `#5dc1b9` sobre `surface-alt` oscuro `#163333` | 6.30 ✅ | Enlaces sobre filas/inputs (oscuro) |
| `border` decorativo (`#e2e8f0` / `#1f4040`) | 1.2–1.4 | Solo separadores decorativos, **nunca** para delimitar un campo |

Estados (texto sobre fondo): `red-600` sobre blanco 4.83, `green-700` 5.02,
`amber-700` 5.02; en oscuro `red-400` 5.72, `green-400` 9.08, `amber-400` 9.48.

Toda combinación nueva se mide antes de usarla y se agrega a esta tabla.

## Diseño responsivo (obligatorio)

Toda pantalla funciona en móvil, tableta y escritorio; si no, no está terminada.

- **Mobile-first:** clases base para móvil, ampliadas con `sm:` (640), `md:` (768),
  `lg:` (1024), `xl:` (1280). Sin breakpoints propios.
- **Anchos de prueba:** 360, 768 y 1280 px. A 360 px no hay desplazamiento
  horizontal de la página.
- **Tablas:** en `< md` se muestran como tarjetas; lo resuelve el componente común
  `Table` (no se crea otra tabla por pantalla).
- **Navegación:** sidebar en `lg+`; menú desplegable accesible en móvil.
- **Formularios:** una columna en móvil, máximo dos en `md+`.
- **Modales:** pantalla completa en móvil; centrados con ancho máximo en `md+`.
- **Áreas táctiles:** mínimo 44 × 44 px (`min-h-11 min-w-11`).
- **Imágenes:** `max-w-full`, relación de aspecto fija, `loading="lazy"`.
- **Texto largo:** `truncate`/`line-clamp` con el valor completo en `title`.

## Modo oscuro

- Claro / oscuro / sistema, persistido y aplicado antes de montar React
  (especificación §5.8). Toda pantalla se revisa en ambos temas.

## Accesibilidad

- Etiqueta visible o `aria-label` en todo control; foco visible con `ring`.
- Navegable con teclado; modales atrapan el foco y cierran con Escape.
- `role="status"` para carga y `role="alert"` para errores.
- La información no depende solo del color: los estados llevan texto o ícono.

## Estados de una vista de datos

Toda vista que carga datos muestra, con los componentes comunes: **cargando**,
**vacío** (`EmptyState`), **error** (`ErrorState` con reintentar) y **contenido**.

## Densidad y textos

- Un título por pantalla (`PageHeader`), acciones principales visibles, sin
  instrucciones largas.
- Español formal (usted). Acciones destructivas o irreversibles piden confirmación
  (con motivo cuando la especificación lo exige).
