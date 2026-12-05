# Especificaciones técnicas: desarrollo integral de una aplicación web

## 1. Objetivo general

Desarrollar una **plataforma web multiempresa** para
**cafeterías-restaurantes**, donde cada empresa gestiona de forma aislada
dos flujos de trabajo: **pedidos en línea para retirar en el
local** y **reservas de mesa**, con pagos, notificaciones por correo y
horario de atención, utilizando una arquitectura cliente-servidor con
tecnologías independientes para frontend y backend.

La solución debe priorizar la seguridad, integridad de los datos,
rendimiento, escalabilidad, mantenibilidad, calidad del código y
facilidad de evolución.

El sistema se ejecuta **solo en entorno local** mediante Docker
(sección 10). No se despliega en servidores externos por ahora; las
recomendaciones de producción quedan documentadas para una etapa
posterior.

### 1.1 Justificación del dominio

Una cafetería-restaurante combina de forma natural ambos flujos: el
cliente compra productos (pedido con pago y stock) y reserva un espacio
en una franja horaria (reserva con capacidad). Esto permite practicar
transacciones, concurrencia (stock y mesas), máquinas de estados, roles,
pagos y notificaciones en un solo sistema coherente, con un horario de
atención que limita la operación.

### 1.2 Alcance funcional

**Incluido (MVP):**

-   Catálogo público de productos por categoría, con imagen, precio y
    disponibilidad (agotado / disponible).
-   Carrito y pedido para **retiro en el local**.
-   Pagos: efectivo al retirar, transferencia con comprobante adjunto y
    tarjeta mediante **pasarela simulada** (sección 1.5).
-   Reservas de mesa por fecha, franja horaria y número de personas, con
    asignación automática de mesa según capacidad.
-   Notificaciones por correo de eventos clave (sección 1.6).
-   Historial de estados visible para el cliente (línea de tiempo del
    pedido o reserva).
-   Paneles por rol: Cliente, Operador, Supervisor, Administrador,
    Superadmin (sección 4.9).
-   Reportes: ventas por día, productos más vendidos, ocupación de mesas
    e inasistencias, con exportación CSV.
-   Configuración de horario de atención y días de cierre.

**Opcional (si el tiempo lo permite, en este orden):**

1.  Pedido anticipado asociado a una reserva (llegar y que la comida
    esté lista).
2.  Comprobante del pedido en PDF (no es factura electrónica del SRI).
3.  Notificaciones dentro de la aplicación (campana con contador).
4.  Recordatorio de reserva por correo 2 horas antes.

**Entrega a domicilio** (añadida el 2026-12-05 por el caso práctico U3 T4): retiro o
domicilio por pedido, zonas con recargo por empresa, direcciones del cliente, estado
`en_camino` y rol Repartidor (detalle en `PLAN_IMPLEMENTACION.md`, Fase 4b.2).

**Fuera de alcance:** facturación electrónica, pasarela de pago real,
cupones, reseñas y aplicación móvil.

### 1.3 Estados y transiciones

Cada cambio de estado se ejecuta en un **servicio** dentro de una
transacción, valida que la transición esté permitida, verifica el
permiso del usuario y registra una fila en `historial_estados` (quién,
de qué estado a cuál, cuándo y motivo). Las transiciones no listadas
están prohibidas (respuesta `409 Conflict`).

#### Pedido

```text
pendiente ──► confirmado ──► en_preparacion ──► listo ──► entregado
    │              │                │                         │
    └──────────────┴────────────────┴──► cancelado            └──► anulado
```

| Transición | Quién | Condición |
|---|---|---|
| (nuevo) → `pendiente` | Cliente | Dentro del horario de pedidos; productos disponibles; stock descontado con `lockForUpdate` |
| `pendiente` → `confirmado` | Sistema / Operador | Pago con tarjeta aprobado (automático), transferencia verificada u Operador acepta pedido en efectivo |
| `confirmado` → `en_preparacion` | Operador | — |
| `en_preparacion` → `listo` | Operador | Envía correo "tu pedido está listo" |
| `listo` → `entregado` | Operador | Si es efectivo, registra el pago en este momento |
| `pendiente` → `cancelado` | Cliente (propio), Operador | Devuelve stock |
| `confirmado` / `en_preparacion` → `cancelado` | Supervisor | Motivo obligatorio; si estaba pagado, genera reembolso |
| `pendiente` → `cancelado` | Sistema | Sin pago tras 30 min, o al llegar la hora de cierre |
| `entregado` → `anulado` | Supervisor | Motivo obligatorio; devolución con reembolso |

#### Reserva

```text
pendiente ──► confirmada ──► en_curso ──► completada
    │             │    └──► no_asistio
    └──► rechazada└──► cancelada
```

| Transición | Quién | Condición |
|---|---|---|
| (nueva) → `confirmada` | Cliente | Hay mesa disponible y el grupo es ≤ 6 personas (límite configurable). Confirmación automática |
| (nueva) → `pendiente` | Cliente | Grupo mayor al límite: requiere aprobación |
| `pendiente` → `confirmada` / `rechazada` | Supervisor | Asigna una o varias mesas; motivo si rechaza |
| `confirmada` → `en_curso` | Operador | Check-in del cliente al llegar |
| `en_curso` → `completada` | Operador | Libera la mesa |
| `confirmada` → `no_asistio` | Operador / Sistema | Automático 15 min después de la hora sin check-in |
| `pendiente` / `confirmada` → `cancelada` | Cliente (propia) | Hasta 2 horas antes del inicio |
| `pendiente` / `confirmada` → `cancelada` | Operador, Supervisor | En cualquier momento, con motivo |

#### Pago (entidad separada del pedido)

| Estado | Significado | Quién lo cambia |
|---|---|---|
| `pendiente` | Creado con el pedido | Sistema |
| `en_revision` | Transferencia con comprobante subido | Cliente (al subir el comprobante) |
| `aprobado` | Pago aceptado | Pasarela simulada, Operador (transferencia o efectivo) |
| `rechazado` | Pago inválido; el cliente puede reintentar | Pasarela simulada, Operador |
| `reembolsado` | Dinero devuelto tras cancelación o anulación | Supervisor |

### 1.4 Horario de atención

-   Horario por defecto: **08:00 a 19:00**, de lunes a domingo, zona
    horaria `America/Guayaquil`. **Cada empresa tiene su propio horario**
    (sección 1.8), editable por su Administrador por día de la semana,
    junto con **días de cierre** (feriados).
-   **Pedidos:** solo se aceptan dentro del horario y hasta 30 minutos
    antes del cierre (**18:30**, corte configurable) para permitir la
    preparación. Fuera de ese rango la API responde `403` con un mensaje
    que indica el próximo horario de apertura.
-   **Reservas:** se pueden solicitar a cualquier hora, pero la franja
    reservada debe empezar después de la apertura y **terminar a más
    tardar a las 19:00**. Duración por defecto: 90 minutos.
-   Al cierre (19:00), el sistema cancela los pedidos que sigan en
    `pendiente` sin pago.
-   El personal (Operador en adelante) **no** está restringido por el
    horario, para poder cerrar pedidos y reservas en curso.
-   Implementación: es una regla de negocio, no un middleware
    (`reglas/05-middleware.md`). `HorarioService` la evalúa desde
    `PedidoService` y `ReservaService`, y lanza `FueraDeHorarioException`
    (`403`). La hora se toma siempre del servidor.
-   El frontend muestra el estado "Abierto / Cerrado — abre a las
    08:00" y deshabilita el botón de pedir fuera del horario.

### 1.5 Pagos

-   Interfaz `PasarelaPago` con una implementación
    `PasarelaSimulada`, que aprueba o rechaza según números de tarjeta
    de prueba documentados (por ejemplo, terminada en `0000` = rechazo).
    Permite cambiar más adelante a una pasarela real (por ejemplo
    Payphone, Kushki o Stripe) sin tocar el resto del sistema.
-   **Nunca** almacenar números de tarjeta, CVV ni fechas de expiración;
    solo método, monto, estado, referencia de la transacción y últimos 4
    dígitos.
-   **Transferencia:** el cliente sube el comprobante (JPG, PNG o PDF,
    máx. 5 MB). Se guarda en almacenamiento **privado** y solo se
    descarga por un endpoint autorizado (dueño del pedido o personal).
-   **Efectivo:** el pedido se confirma al ser aceptado por el Operador y
    el pago se aprueba al entregar.
-   Los montos se guardan como `numeric(10,2)`, nunca como `float`. El
    total del pedido se calcula en el backend a partir de los precios de
    la base de datos, nunca del valor enviado por el frontend.
-   El pago con pasarela usa `Idempotency-Key` para evitar cobros
    duplicados por doble clic o reintentos.

### 1.6 Notificaciones por correo

Enviadas mediante **colas** (`queue` con driver `database`, sin Redis)
para no retrasar la respuesta HTTP. En local, los correos se capturan
con **Mailpit** (sección 10), sin enviarse a destinatarios reales.

| Evento | Destinatario |
|---|---|
| Registro de cuenta (bienvenida / verificación) | Cliente |
| Pedido confirmado (resumen de la compra y total) | Cliente |
| Pedido listo para retirar | Cliente |
| Pedido cancelado o anulado (con motivo y reembolso si aplica) | Cliente |
| Pago rechazado o comprobante no válido | Cliente |
| Reserva confirmada, rechazada o cancelada | Cliente |
| Reserva de grupo grande pendiente de aprobación | Supervisores |
| Recuperación de contraseña | Usuario |

Los correos usan plantillas Markdown de Laravel con la paleta turquesa
y no incluyen datos sensibles (contraseñas, datos de tarjeta).

### 1.7 Modelo de datos propuesto

Normalizado en 3FN; se ajustará en la fase de diseño. Todas las tablas
del negocio llevan además `empresa_id` y sus restricciones únicas son
compuestas por empresa (sección 1.8), y un `uuid` que es el único
identificador expuesto por la API (`reglas/08-base-de-datos-3fn-orm.md`).

| Tabla | Campos principales | Notas |
|---|---|---|
| `roles`, `permissions`, `permission_role` | `nombre`, `slug` | Sección 4.9 |
| `users` | `role_id`, `nombre`, `email`, `telefono`, `is_active` | `email` único |
| `categorias` | `nombre`, `slug`, `orden`, `activa` | |
| `productos` | `categoria_id`, `nombre`, `descripcion`, `precio`, `imagen_path`, `stock` (nullable), `disponible` | `CHECK (precio > 0)`, `CHECK (stock >= 0)` |
| `pedidos` | `user_id`, `codigo`, `estado`, `total`, `notas`, `reserva_id` (nullable, opcional 1.2) | Índice (`estado`, `created_at`) |
| `pedido_items` | `pedido_id`, `producto_id`, `cantidad`, `precio_unitario`, `subtotal` | `precio_unitario` guarda el precio histórico (desnormalización justificada) |
| `pagos` | `pedido_id`, `metodo`, `estado`, `monto`, `referencia`, `comprobante_path`, `ultimos4`, `idempotency_key` | `idempotency_key` único |
| `mesas` | `numero`, `capacidad`, `zona`, `activa` | |
| `reservas` | `user_id`, `codigo`, `fecha`, `inicio`, `fin`, `personas`, `estado`, `notas` | `CHECK (fin > inicio)` |
| `reserva_mesa` | `reserva_id`, `mesa_id`, `periodo` (`tstzrange`) | Restricción `EXCLUDE` de PostgreSQL que impide reservar la misma mesa en franjas solapadas |
| `horarios_atencion` | `dia_semana`, `apertura`, `cierre`, `activo` | |
| `cierres_especiales` | `fecha`, `motivo` | |
| `historial_estados` | `estadoable_type`, `estadoable_id`, `de`, `a`, `user_id`, `motivo` | Polimórfica para pedidos, reservas y pagos |
| `audit_logs` | `user_id`, `accion`, `entidad`, `valores_antes`, `valores_despues`, `ip` | Sección 4.9.4 |
| `jobs`, `failed_jobs`, `sessions` | — | Tablas estándar de Laravel |

**Concurrencia:**

-   Stock: `SELECT … FOR UPDATE` sobre los productos del pedido dentro
    de la transacción.
-   Mesas: la restricción `EXCLUDE USING gist` (extensión `btree_gist`)
    en `reserva_mesa` garantiza en la base de datos que dos reservas
    simultáneas no obtengan la misma mesa, aunque fallen los controles
    de la aplicación. El servicio captura la violación y responde `409`.

### 1.8 Multiempresa (multitenant)

La aplicación es una **plataforma multiempresa**: varias
cafeterías-restaurantes (empresas, *tenants*) usan el mismo sistema, y
cada una ve **únicamente sus propios datos**. Solo el **Superadmin**
(administrador de la plataforma) puede ver y gestionar todas las
empresas.

#### Estrategia

-   **Una base de datos y un esquema compartidos**, con columna
    `empresa_id` (FK `NOT NULL` a `empresas`) en toda tabla que
    pertenezca a una empresa. Es la opción más simple de mantener con
    Laravel y suficiente para el alcance; bases o esquemas separados por
    empresa quedan descartados por su costo de migraciones y operación.
-   Tabla `empresas`: `nombre`, `slug` (único), `ruc` (único), `email`,
    `telefono`, `direccion`, `zona_horaria` (por defecto
    `America/Guayaquil`), `logo_path`, `activa`.

#### Tablas por empresa y globales

| Con `empresa_id` | Globales (sin `empresa_id`) |
|---|---|
| `categorias`, `productos`, `mesas`, `pedidos`, `pedido_items`, `pagos`, `reservas`, `reserva_mesa`, `horarios_atencion`, `cierres_especiales`, `historial_estados`, `audit_logs`\*, `configuraciones` | `empresas`, `roles`, `permissions`, `permission_role`, `users`\*\* |

\* `audit_logs.empresa_id` es nullable solo para acciones de plataforma
del Superadmin.\
\*\* `users.empresa_id` es **obligatorio para el personal** (Operador,
Supervisor, Administrador) y `NULL` para Clientes y Superadmin (regla
validada con `CHECK` y en el servicio).

#### Clientes

Los **Clientes son globales**: una sola cuenta permite comprar y
reservar en cualquier empresa activa (modelo tipo *marketplace*). Cada
pedido o reserva pertenece a una empresa. Así:

-   El Visitante elige la cafetería desde un listado o por URL
    (`/e/{slug}`) y ve solo su catálogo, horario y disponibilidad.
-   El Cliente ve sus pedidos y reservas de todas las empresas en "Mis
    pedidos", agrupados por empresa.
-   El personal de una empresa solo ve a los Clientes que tienen pedidos
    o reservas **con esa empresa**, y solo los datos de esas operaciones.

#### Aislamiento obligatorio

1.  **Scope global de Eloquent** (`BelongsToEmpresa` trait +
    `EmpresaScope`) en todos los modelos por empresa: filtra
    automáticamente por la empresa del usuario autenticado y asigna
    `empresa_id` al crear. Desactivarlo (`withoutGlobalScope`) solo está
    permitido en código de plataforma del Superadmin y debe revisarse.
2.  **Middleware `ResolveEmpresa`**: determina la empresa actual:
    -   Personal → siempre `user.empresa_id`; cualquier `empresa_id`
        enviado por el cliente HTTP se ignora.
    -   Cliente / Visitante → la empresa del `slug` en la ruta
        (`/api/empresas/{slug}/productos`), que debe estar activa.
    -   Superadmin → rutas de plataforma (`/api/plataforma/...`) o la
        empresa elegida explícitamente en la ruta.
3.  **Policies**: además del permiso, verifican que
    `recurso.empresa_id === empresa actual`. Recurso de otra empresa →
    `404`.
4.  **Integridad en la base de datos**: claves únicas compuestas por
    empresa (`UNIQUE (empresa_id, slug)` en productos y categorías,
    `UNIQUE (empresa_id, numero)` en mesas, `UNIQUE (empresa_id,
    codigo)` en pedidos y reservas) y **claves foráneas compuestas**
    (`(empresa_id, producto_id)` → `productos(empresa_id, id)`) para que
    un pedido no pueda contener productos ni mesas de otra empresa.
5.  **Defensa en profundidad (recomendada):** *Row-Level Security* de
    PostgreSQL con `SET app.empresa_id` por solicitud, para que un
    descuido en una consulta no exponga datos ajenos. Se implementa
    después del MVP si el tiempo lo permite.
6.  Caché, colas y archivos también se separan: claves de caché con
    prefijo `empresa:{id}:`, los *jobs* llevan `empresa_id` y lo
    restauran al ejecutarse, y los archivos se guardan en
    `empresas/{id}/...`.

#### Funciones de plataforma (solo Superadmin)

-   Alta de empresa con su primer Administrador (en una transacción).
-   Editar datos, **suspender** o reactivar empresas. Una empresa
    suspendida no aparece en el listado público, no acepta pedidos ni
    reservas y su personal no puede iniciar sesión; los datos se
    conservan.
-   Listado de empresas con métricas globales (pedidos, ventas,
    reservas por empresa) y auditoría de plataforma.
-   Al operar dentro de una empresa, el Superadmin lo hace por rutas
    explícitas con la empresa en la URL, y cada acción queda auditada
    con su usuario.

#### Configuración por empresa

Horario de atención (por defecto 08:00–19:00, corte de pedidos 18:30),
días de cierre, límite de personas para aprobación de reservas (por
defecto 6), duración de la reserva (90 min), tiempo máximo sin pago (30
min) y métodos de pago habilitados se guardan **por empresa** en
`configuraciones` y `horarios_atencion`.

#### Datos de prueba

Los seeders crean al menos **dos empresas** con catálogo, mesas,
personal de cada rol, clientes compartidos, pedidos y reservas, para
poder demostrar y probar el aislamiento.

## 2. Stack tecnológico establecido

Utilizar las siguientes tecnologías, respetando su función dentro de la
arquitectura:

  -----------------------------------------------------------------------
  Capa o responsabilidad              Tecnología
  ----------------------------------- -----------------------------------
  Base de datos relacional            PostgreSQL

  Backend                             Laravel + PHP

  Arquitectura backend                MVC, complementada con servicios
                                      cuando corresponda

  ORM                                 Eloquent ORM (nativo de Laravel)

  Persistencia y estructura de BD     Laravel Migrations

  Datos iniciales y de prueba         Seeders y Factories

  Comunicación frontend-backend       API REST con JSON

  Autenticación de API                Laravel Sanctum

  Frontend                            React

  Lenguaje frontend                   TypeScript

  Herramienta de desarrollo y         Vite
  compilación                         

  Estilos                             Tailwind CSS

  Navegación                          React Router

  Solicitudes HTTP                    Axios

  Gestión del estado del servidor y   TanStack Query
  caché                               

  Formularios                         React Hook Form

  Validación de datos en frontend     Zod

  Pruebas backend                     Pest o PHPUnit

  Pruebas frontend                    Vitest y React Testing Library

  Calidad y formato de código         ESLint y Prettier

  Contenerización y orquestación      Docker y Docker Compose
  -----------------------------------------------------------------------

No sustituir estas tecnologías sin justificar técnicamente la necesidad
y solicitar aprobación.

## 3. Arquitectura general

Implementar dos aplicaciones independientes:

1.  **Backend:** Laravel, responsable de la lógica de negocio,
    autenticación, autorización, validaciones definitivas, procesamiento
    de operaciones y acceso a PostgreSQL.
2.  **Frontend:** React con TypeScript, responsable de la interfaz,
    navegación, formularios, experiencia de usuario y presentación de la
    información.

Ambas aplicaciones deben comunicarse mediante una **API REST** que
intercambie datos en formato JSON.

Mantener la lógica de negocio en el backend. Las validaciones del
frontend mejoran la experiencia de usuario, pero nunca sustituyen las
validaciones y controles obligatorios del backend.

La arquitectura debe permitir que, en el futuro, otros clientes (por
ejemplo, una aplicación móvil) puedan consumir la API sin duplicar la
lógica de negocio.

## 4. Backend: Laravel

### 4.1 Arquitectura y organización

-   Implementar el patrón MVC de Laravel, manteniendo una separación
    clara de responsabilidades.
-   Utilizar controladores para recibir solicitudes, coordinar el flujo
    y devolver respuestas HTTP; evitar colocar en ellos lógica de
    negocio extensa.
-   Utilizar servicios para encapsular procesos de negocio cuando su
    complejidad lo justifique.
-   Utilizar Form Requests para centralizar validaciones de entrada.
-   Aplicar los principios SOLID, bajo acoplamiento y alta cohesión.
-   Evitar duplicación de código y dependencias rígidas entre
    componentes.
-   Incorporar interfaces, contratos o repositorios únicamente cuando
    aporten una abstracción útil y justificada.
-   Respetar las convenciones de Laravel y los estándares PSR
    aplicables.
-   Mantener nombres claros y consistentes para clases, métodos,
    variables, tablas, columnas, rutas y archivos.

### 4.2 Base de datos PostgreSQL y Eloquent ORM

-   Utilizar PostgreSQL como motor de base de datos.
-   Utilizar Eloquent ORM, el ORM nativo de Laravel, para mapear
    entidades y gestionar la persistencia.
-   Diseñar una base de datos normalizada, preferiblemente hasta la
    tercera forma normal (3FN), siempre que las reglas de negocio lo
    permitan.
-   Identificar entidades, atributos, claves primarias, claves foráneas
    y relaciones.
-   Definir correctamente relaciones uno a uno, uno a muchos y muchos a
    muchos, según el dominio.
-   Aplicar restricciones `NOT NULL`, `UNIQUE`, `CHECK` y claves
    foráneas cuando correspondan.
-   Crear índices para columnas consultadas o filtradas frecuentemente,
    evitando índices innecesarios.
-   Evitar redundancia y anomalías de inserción, actualización o
    eliminación.
-   Justificar cualquier desnormalización que sea necesaria por
    rendimiento o requisitos específicos.
-   Configurar la conexión mediante variables de entorno; no incluir
    credenciales en el código fuente.

### 4.3 Migraciones, seeders y factories

-   Crear y mantener la estructura de la base de datos mediante
    migraciones de Laravel.
-   Garantizar que una instalación limpia pueda crear la estructura con
    `php artisan migrate`.
-   Crear seeders para insertar los datos iniciales necesarios.
-   Crear factories para generar datos de prueba coherentes.
-   Crear un seeder principal que coordine los seeders requeridos y
    pueda ejecutarse mediante `php artisan db:seed`.
-   Respetar el orden de creación de registros y las dependencias entre
    entidades.
-   Evitar datos de prueba contradictorios o que incumplan las
    restricciones de integridad.
-   Documentar los comandos necesarios para migrar, poblar y reiniciar
    la base de datos en entornos de desarrollo.
-   No ejecutar comandos destructivos como `migrate:fresh` en entornos
    con datos importantes.

### 4.4 API REST

-   Definir rutas API claras, consistentes y organizadas por recurso o
    funcionalidad.
-   Utilizar correctamente los métodos HTTP (`GET`, `POST`, `PUT`,
    `PATCH` y `DELETE`).
-   Mantener convenciones uniformes para nombres de rutas, parámetros y
    recursos.
-   Devolver respuestas JSON con una estructura consistente.
-   Utilizar códigos HTTP adecuados, por ejemplo: `200`, `201`, `204`,
    `400`, `401`, `403`, `404`, `409`, `422` y `500`, según el
    escenario.
-   Implementar paginación, filtros y ordenamiento cuando corresponda.
-   Evitar exponer detalles internos, trazas, consultas SQL o
    información sensible en las respuestas.
-   Documentar los endpoints, parámetros, respuestas y posibles errores.
    Utilizar OpenAPI/Swagger si resulta conveniente para el alcance del
    proyecto.
-   Configurar CORS de forma restrictiva para permitir únicamente los
    orígenes necesarios.

### 4.5 Validaciones y reglas de negocio

-   Validar todos los datos recibidos por la API.
-   Utilizar Form Requests para organizar las reglas de validación.
-   Comprobar campos obligatorios, tipos, formatos, longitudes, rangos,
    unicidad y existencia de referencias relacionadas.
-   Verificar las reglas del flujo de trabajo y las transiciones de
    estado permitidas.
-   Prevenir operaciones duplicadas o incompatibles con el estado actual
    de un registro.
-   Combinar validaciones de aplicación con restricciones de base de
    datos cuando corresponda.
-   Devolver errores de validación comprensibles y estructurados, con
    código HTTP `422` cuando aplique.
-   No confiar en datos, identificadores, roles o permisos enviados por
    el frontend sin verificarlos en el backend.

### 4.6 Transacciones y concurrencia

-   Utilizar `DB::transaction()` en operaciones que involucren varias
    escrituras relacionadas.
-   Garantizar que una operación se confirme completamente o se revierta
    ante un error.
-   Aplicar rollback cuando una parte del proceso falle.
-   Evaluar el uso de bloqueos de filas (`lockForUpdate`) cuando exista
    riesgo de que solicitudes concurrentes modifiquen el mismo recurso.
-   Definir mecanismos para prevenir duplicidad en operaciones
    sensibles, utilizando restricciones únicas e idempotencia cuando
    corresponda.
-   No mantener transacciones abiertas durante tareas externas o
    procesos prolongados que no requieran bloquear la base de datos.
-   Probar escenarios de éxito, fallo y concurrencia.

### 4.7 Manejo de errores y registros

-   Gestionar excepciones de forma centralizada y consistente.
-   Diferenciar errores de validación, autenticación, autorización,
    recursos inexistentes, conflictos y errores inesperados.
-   Devolver mensajes adecuados sin revelar detalles internos.
-   Registrar información útil para diagnóstico mediante el sistema de
    logs de Laravel.
-   No registrar contraseñas, tokens ni datos sensibles.
-   Evitar capturar excepciones para ignorarlas; gestionarlas,
    registrarlas y responder apropiadamente.
-   Definir respuestas de error uniformes para toda la API.

### 4.8 Middleware, autenticación y autorización

Analizar las necesidades reales del sistema e implementar los middleware
correspondientes.

Considerar:

-   Autenticación mediante Laravel Sanctum.
-   Autorización por usuario, roles y permisos, según los requisitos.
-   Protección de rutas privadas.
-   Limitación de solicitudes mediante Rate Limiting.
-   Restricciones de horario de funcionamiento si el proceso de negocio
    lo requiere.
-   Verificación de permisos para operaciones sensibles.
-   Configuración CORS y controles de seguridad apropiados.

Justificar cada middleware, explicar su función y especificar las rutas
a las que se aplica. No crear middleware innecesarios. El catálogo
aprobado (nativos configurados y el único propio, `ResolveEmpresa`), los
candidatos descartados y el criterio para aprobar uno nuevo están en
`reglas/05-middleware.md`.

Definir correctamente el mecanismo de autenticación de Sanctum según el
tipo de cliente y despliegue. No almacenar tokens de autenticación en
lugares inseguros del navegador.

### 4.9 Tipos de usuario, roles y permisos

El sistema utiliza **control de acceso basado en roles (RBAC)**: cada
usuario tiene un rol, cada rol agrupa permisos, y el backend verifica
**permisos** (no nombres de rol) en cada operación. Los permisos del
personal siempre se aplican **dentro de su empresa** (sección 1.8): un
Administrador, Supervisor u Operador nunca ve datos de otra empresa.

#### 4.9.1 Tipos de usuario

| Rol | Descripción | Cómo se obtiene |
|---|---|---|
| **Visitante** | Persona no autenticada. Ve el catálogo, el horario y la disponibilidad general. | Sin cuenta |
| **Cliente** | Hace pedidos, paga, reserva mesas y sigue el estado de lo suyo. | Registro público (siempre recibe este rol) |
| **Operador** | Personal de mostrador/cocina/salón de **una empresa**. Procesa pedidos, verifica pagos y atiende reservas del día. | Asignado por un Administrador |
| **Supervisor** | Encargado de turno de **una empresa**. Todo lo del Operador más decisiones de excepción: cancelaciones tardías, anulaciones, reembolsos, aprobación de grupos grandes y disponibilidad del día. | Asignado por un Administrador |
| **Administrador** (de empresa) | Dueño o gerente de **una empresa**. Catálogo, precios, mesas, personal, horarios, reportes y auditoría **solo de su empresa**. | Creado por el Superadmin al dar de alta la empresa, o por otro Administrador de la misma empresa |
| **Superadmin** (administrador de plataforma) | **Único rol que ve todas las empresas.** Da de alta, suspende y configura empresas, crea sus Administradores y ve reportes globales. No pertenece a ninguna empresa. | Creado por seeder o comando Artisan; nunca por registro ni API pública |

#### 4.9.2 Funciones del Supervisor

El Supervisor existe para separar la operación diaria (Operador) de las
decisiones que afectan dinero o excepciones, sin darle acceso a la
configuración del negocio (Administrador):

1.  Todo lo que puede hacer el Operador.
2.  Cancelar pedidos ya confirmados o en preparación, y anular pedidos
    entregados, siempre con motivo.
3.  Aprobar **reembolsos** de pedidos cancelados o anulados.
4.  Aprobar o rechazar **reservas de grupos grandes** y asignarles mesas.
5.  Gestionar la **disponibilidad del día**: marcar productos como
    agotados, ajustar stock y bloquear mesas o franjas (por ejemplo, mesa
    dañada o evento privado).
6.  Ver **reportes operativos del día/turno**: pedidos por estado,
    ventas del día, ocupación, inasistencias.
7.  Consultar la **auditoría de operaciones** (cambios de estado,
    cancelaciones, reembolsos), no la de usuarios ni configuración.

**No puede:** gestionar usuarios, cambiar precios o catálogo, modificar
horarios ni ver reportes históricos completos.

#### 4.9.3 Catálogo de permisos

| Permiso | Descripción |
|---|---|
| `catalogo.ver` | Consultar catálogo, horario y disponibilidad |
| `catalogo.gestionar` | Crear/editar productos, categorías, precios y mesas |
| `disponibilidad.gestionar` | Marcar agotado, ajustar stock, bloquear mesas o franjas |
| `pedidos.crear` | Crear pedidos propios |
| `pedidos.ver_propios` | Ver pedidos propios y su historial |
| `pedidos.cancelar_propios` | Cancelar pedidos propios en estado `pendiente` |
| `pedidos.ver_todos` | Ver pedidos de todos los clientes |
| `pedidos.procesar` | Confirmar, preparar, marcar listo, entregar, cancelar `pendiente` |
| `pedidos.cancelar_confirmados` | Cancelar pedidos `confirmado` o `en_preparacion` |
| `pedidos.anular` | Anular pedidos `entregado` |
| `pagos.verificar` | Aprobar o rechazar transferencias y registrar efectivo |
| `pagos.reembolsar` | Marcar pagos como reembolsados |
| `reservas.crear` | Crear reservas propias |
| `reservas.ver_propias` | Ver reservas propias |
| `reservas.cancelar_propias` | Cancelar reservas propias hasta 2 h antes |
| `reservas.ver_todas` | Ver todas las reservas y la ocupación |
| `reservas.gestionar` | Check-in, completar, no asistió, cancelar con motivo |
| `reservas.aprobar` | Aprobar o rechazar reservas de grupos grandes |
| `usuarios.ver` | Listar y consultar usuarios |
| `usuarios.gestionar` | Crear, editar, activar/desactivar usuarios |
| `roles.asignar` | Cambiar el rol de un usuario |
| `reportes.operativos` | Reportes del día/turno |
| `reportes.completos` | Reportes históricos, exportación CSV |
| `configuracion.gestionar` | Horarios, cierres, límites y parámetros |
| `auditoria.operaciones` | Auditoría de estados, cancelaciones y reembolsos |
| `auditoria.completa` | Toda la auditoría de la empresa, incluidos usuarios y configuración |
| `empresas.gestionar` | Crear, editar, suspender empresas y crear su primer Administrador |
| `plataforma.reportes` | Reportes y auditoría globales de todas las empresas |

#### 4.9.4 Matriz de permisos por rol

V = Visitante, C = Cliente, O = Operador, S = Supervisor, A =
Administrador, SA = Superadmin.

| Permiso | V | C | O | S | A | SA |
|---|:-:|:-:|:-:|:-:|:-:|:-:|
| `catalogo.ver` | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ |
| `catalogo.gestionar` | | | | | ✔ | ✔ |
| `disponibilidad.gestionar` | | | | ✔ | ✔ | ✔ |
| `pedidos.crear` | | ✔ | | | | |
| `pedidos.ver_propios` | | ✔ | | | | |
| `pedidos.cancelar_propios` | | ✔ | | | | |
| `pedidos.ver_todos` | | | ✔ | ✔ | ✔ | ✔ |
| `pedidos.procesar` | | | ✔ | ✔ | ✔ | ✔ |
| `pedidos.cancelar_confirmados` | | | | ✔ | ✔ | ✔ |
| `pedidos.anular` | | | | ✔ | ✔ | ✔ |
| `pagos.verificar` | | | ✔ | ✔ | ✔ | ✔ |
| `pagos.reembolsar` | | | | ✔ | ✔ | ✔ |
| `reservas.crear` | | ✔ | | | | |
| `reservas.ver_propias` | | ✔ | | | | |
| `reservas.cancelar_propias` | | ✔ | | | | |
| `reservas.ver_todas` | | | ✔ | ✔ | ✔ | ✔ |
| `reservas.gestionar` | | | ✔ | ✔ | ✔ | ✔ |
| `reservas.aprobar` | | | | ✔ | ✔ | ✔ |
| `usuarios.ver` | | | ✔\* | ✔\* | ✔ | ✔ |
| `usuarios.gestionar` | | | | | ✔\*\* | ✔ |
| `roles.asignar` | | | | | ✔\*\* | ✔ |
| `reportes.operativos` | | | | ✔ | ✔ | ✔ |
| `reportes.completos` | | | | | ✔ | ✔ |
| `configuracion.gestionar` | | | | | ✔ | ✔ |
| `auditoria.operaciones` | | | | ✔ | ✔ | ✔ |
| `auditoria.completa` | | | | | ✔ | ✔ |
| `empresas.gestionar` | | | | | | ✔ |
| `plataforma.reportes` | | | | | | ✔ |

\* Operador y Supervisor solo ven nombre y contacto de clientes con
pedidos o reservas que atienden.\
\*\* El Administrador solo gestiona y asigna los roles **Cliente**,
**Operador** y **Supervisor**; no puede crear, modificar ni degradar
Administradores ni Superadministradores.

Todo usuario autenticado puede ver y editar su propio perfil y cambiar
su contraseña; esto no requiere permiso adicional. El personal no crea
pedidos ni reservas a nombre propio; si se requiere registrar pedidos de
mostrador, se agregará el permiso `pedidos.crear_para_cliente`.

#### 4.9.5 Reglas obligatorias

-   El registro público **siempre** asigna el rol Cliente; el rol nunca
    se acepta desde el cuerpo de la solicitud de registro.
-   Ningún usuario puede asignarse un rol a sí mismo ni asignar un rol
    igual o superior al propio (prevención de escalada de privilegios).
-   No se puede desactivar, eliminar ni degradar al **último**
    Superadmin activo.
-   Un usuario no puede desactivarse ni eliminarse a sí mismo desde la
    gestión de usuarios.
-   Al desactivar un usuario o cambiar su rol, revocar sus sesiones y
    tokens activos.
-   Los usuarios se desactivan (`is_active = false`) en lugar de
    eliminarse cuando tienen pedidos o reservas, para preservar el
    historial.
-   **Aislamiento entre empresas:** todo acceso del personal a un
    recurso de otra empresa responde `404`. El `empresa_id` nunca se
    acepta desde el frontend para usuarios que no sean Superadmin; se
    toma del usuario autenticado.
-   **Propiedad del recurso:** un Cliente solo accede a sus propios
    pedidos, pagos, comprobantes y reservas. Si intenta acceder a uno
    ajeno, responder `404` (no `403`) para no revelar su existencia.
-   Registrar en auditoría: intentos de inicio de sesión fallidos
    repetidos, cambio de rol, activación/desactivación, cambios de
    estado, cancelaciones de personal, anulaciones, reembolsos, cambios
    de precio y de configuración (quién, qué, cuándo, valor anterior y
    nuevo, IP).

#### 4.9.6 Implementación

-   **Base de datos:** tablas `roles`, `permissions` y `permission_role`;
    columna `users.role_id` (FK, `NOT NULL`) y `users.is_active`. Roles y
    permisos se crean mediante seeders idempotentes (`updateOrCreate`),
    no desde la interfaz.
-   **Backend:** **Policies** por modelo (`PedidoPolicy`,
    `ReservaPolicy`, `PagoPolicy`, `UserPolicy`) y **Gates** de Laravel;
    `Gate::before` concede todo al Superadmin. Los controladores llaman a
    `authorize()` o usan el middleware `can:`. No comparar nombres de rol
    con `if` dispersos en el código.
-   La Policy valida el **permiso**; el servicio valida la **transición
    de estado** (sección 1.3). Ambas comprobaciones son obligatorias.
-   Implementación nativa de Laravel (Gates + Policies + 3 tablas). El
    paquete `spatie/laravel-permission` es una alternativa válida, pero
    solo se incorpora con justificación y aprobación (sección 2).
-   Cachear los permisos del usuario por solicitud HTTP (o en caché con
    invalidación al cambiar roles/permisos).
-   Usuario desactivado: el login lo rechaza y, al desactivarlo, se
    revocan sus sesiones y tokens (no requiere middleware; ver
    `reglas/05-middleware.md`).
-   **Frontend:** `GET /api/me` devuelve el usuario, su rol y su lista de
    permisos. React los usa **solo** para mostrar u ocultar menús,
    botones y rutas (`<RequirePermission>` en React Router, hook
    `useCan('pedidos.procesar')`). La seguridad real está siempre en el
    backend.
-   Página de inicio por rol tras el login:

| Rol | Página de inicio |
|---|---|
| Cliente | Catálogo + accesos a "Mis pedidos" y "Mis reservas" |
| Operador | Tablero de pedidos del día (columnas por estado) y reservas de hoy |
| Supervisor | Tablero del Operador + bandeja de excepciones (grupos por aprobar, reembolsos) y resumen del turno |
| Administrador | Panel con métricas, catálogo, usuarios, configuración |
| Superadmin | Panel del Administrador + gestión de administradores |

-   **Pruebas:** por cada endpoint protegido, probar acceso permitido,
    denegado (`403`), no autenticado (`401`) y recurso ajeno (`404`).
    Probar las reglas de 4.9.5 (escalada, último Superadmin,
    autodesactivación), el **aislamiento entre empresas** (un usuario
    de la empresa A no puede leer, modificar ni listar datos de la
    empresa B en ningún endpoint) y cada transición de la sección 1.3 con el rol
    permitido y con uno no permitido.

### 4.10 Rendimiento y latencia

Analizar posibles problemas de latencia tanto en el inicio como durante
la ejecución de la aplicación.

-   Optimizar consultas y evitar el problema N+1 mediante Eager Loading
    (`with()`).
-   Seleccionar únicamente las columnas necesarias cuando sea
    conveniente.
-   Utilizar índices adecuados y revisar consultas lentas.
-   Implementar paginación para conjuntos de datos grandes.
-   Evitar consultas repetidas y procesamiento innecesario.
-   Evaluar caché cuando exista una mejora medible y una estrategia
    clara de invalidación.
-   Utilizar colas para tareas prolongadas o que no necesiten bloquear
    la respuesta HTTP.
-   Medir el rendimiento antes y después de realizar optimizaciones.
-   No incorporar caché, colas o complejidad adicional sin una necesidad
    identificada.

## 5. Frontend: React con TypeScript

### 5.1 Arquitectura y organización

-   Utilizar React con TypeScript y Vite.
-   Organizar el frontend por funcionalidades o dominios, evitando
    concentrar toda la aplicación en componentes genéricos o archivos
    demasiado grandes.
-   Mantener componentes pequeños, reutilizables y con responsabilidades
    claras.
-   Separar presentación, lógica de interacción, acceso a servicios y
    tipos de datos.
-   Utilizar hooks personalizados para encapsular lógica reutilizable.
-   Evitar componentes con demasiadas responsabilidades y dependencias
    innecesarias.
-   Aplicar convenciones consistentes de nombres y estructura.
-   Utilizar TypeScript de forma estricta; evitar el uso indiscriminado
    de `any`.
-   Mantener una configuración coherente de ESLint y Prettier.

### 5.2 Herramientas del frontend

-   **React:** construcción de interfaces basadas en componentes.
-   **TypeScript:** tipado estático de propiedades, estados, modelos y
    respuestas de API.
-   **Vite:** entorno de desarrollo y compilación.
-   **React Router:** navegación y definición de rutas.
-   **Axios:** cliente HTTP centralizado para comunicarse con Laravel.
-   **TanStack Query:** gestión de datos provenientes del servidor,
    caché, estados de carga, errores y actualización de consultas.
-   **React Hook Form:** gestión de formularios.
-   **Zod:** validación de estructuras y datos en el frontend.
-   **Tailwind CSS:** estilos consistentes y diseño responsivo.
-   **Vitest y React Testing Library:** pruebas de componentes y
    comportamiento.

No incorporar librerías adicionales si las herramientas definidas cubren
la necesidad.

### 5.3 Organización sugerida de carpetas

La siguiente estructura es una referencia inicial. Ajustarla según las
funcionalidades reales del sistema, sin crear carpetas vacías o capas
innecesarias.

``` text
frontend/
├── public/
├── src/
│   ├── assets/
│   ├── components/
│   │   ├── common/
│   │   ├── forms/
│   │   └── layout/
│   ├── features/
│   │   ├── auth/
│   │   ├── users/
│   │   └── [feature]/
│   ├── hooks/
│   ├── layouts/
│   ├── pages/
│   ├── routes/
│   ├── services/
│   │   ├── api.ts
│   │   └── [feature].service.ts
│   ├── types/
│   ├── validations/
│   ├── utils/
│   ├── App.tsx
│   └── main.tsx
├── package.json
├── tsconfig.json
└── vite.config.ts
```

### 5.4 Comunicación con la API

-   Centralizar la configuración de Axios en un cliente HTTP.
-   Definir servicios por funcionalidad para evitar solicitudes HTTP
    dispersas en los componentes.
-   Tipar las solicitudes y respuestas mediante TypeScript.
-   Gestionar estados de carga, éxito y error.
-   Utilizar TanStack Query para consultas, caché, invalidación y
    sincronización de datos del servidor.
-   Gestionar correctamente sesiones, autenticación y expiración de
    credenciales.
-   No duplicar reglas de negocio en el frontend.
-   No confiar en controles visuales como mecanismo de seguridad; el
    backend debe verificar cada operación.

### 5.5 Formularios y validaciones

-   Utilizar React Hook Form para gestionar formularios.
-   Utilizar Zod para validar datos antes de enviarlos.
-   Mostrar mensajes claros y accesibles para los errores.
-   Integrar los errores de validación devueltos por Laravel.
-   Evitar duplicar reglas complejas de negocio: las reglas definitivas
    deben residir en el backend.
-   Deshabilitar acciones durante operaciones en curso cuando sea
    necesario para evitar envíos accidentales repetidos.

### 5.6 Interfaz y experiencia de usuario

-   Utilizar Tailwind CSS para mantener consistencia visual.
-   Diseñar interfaces responsivas para escritorio, tabletas y móviles.
-   Mantener componentes de interfaz reutilizables.
-   Proporcionar estados visuales para carga, ausencia de datos, éxito y
    error.
-   Considerar accesibilidad, navegación por teclado, etiquetas y
    contraste.
-   Mantener una separación entre componentes de presentación y
    componentes que gestionan datos cuando aporte claridad.

### 5.7 Paleta de colores (identidad turquesa)

Utilizar la paleta turquesa del proyecto de referencia
`ProyectoFrameworkYDesarrolloWeb`. Definir los colores **una sola vez**
como tokens de tema de Tailwind CSS (directiva `@theme` en
`src/index.css` con Tailwind v4, o `theme.extend.colors` si se usa v3) y
consumirlos por nombre semántico (`bg-primary`, `text-primary`,
`ring-primary`, etc.). No repetir valores hexadecimales en los
componentes (`bg-[#20b2aa]`).

  -----------------------------------------------------------------------
  Token               Hex         Uso
  ------------------- ----------- ---------------------------------------
  `primary`           `#20b2aa`   Color de marca: fondo de botones
                                  principales (con texto oscuro),
                                  anillos de foco, bordes activos,
                                  `theme-color`. **Nunca como texto
                                  sobre fondo claro** (2.62:1)

  `primary-hover`     `#008080`   Hover/activo de botones y enlaces en
                                  modo claro; texto de énfasis

  `primary-soft`      `#5dc1b9`   Hover de enlaces secundarios, bordes
                                  suaves, gradientes (tono medio)

  `primary-bright`    `#40d9d8`   Insignias y acentos luminosos

  `primary-muted`     `#338b85`   Inicio de gradientes, texto secundario
                                  de marca

  `primary-pale`      `#9ce0db`   Fondos suaves (usar con opacidad
                                  `/30`), chips

  `primary-subtle`    `#b9e4df`   Texto claro sobre fondos oscuros de
                                  marca

  `primary-deep`      `#005954`   Fin de gradientes, encabezados oscuros

  `accent`            `#00ced1`   Acento puntual (uso limitado)

  `accent-hover`      `#40e5e8`   Hover del acento
  -----------------------------------------------------------------------

-   Neutros: escala `slate` de Tailwind (`slate-50` a `slate-900`) para
    fondos, bordes y textos.
-   Estados: `red` para error, `amber` para advertencia, `green` para
    éxito y `sky` para información, con sus variantes `50`/`100` como
    fondo y `600`/`700` como texto.
-   Contraste: el texto blanco sobre `#20b2aa` no alcanza 4.5:1 (≈2.6:1).
    En botones con texto blanco usar `primary-hover` (`#008080`, ≈4.8:1)
    como fondo, o usar `#20b2aa` con texto oscuro (`#042f2e`, 5.52:1). La
    tabla de contrastes medidos y las combinaciones prohibidas está en
    `reglas/07-interfaz-paleta-responsiva.md`. Verificar
    que todo texto cumpla WCAG AA (4.5:1 texto normal, 3:1 texto grande y
    componentes de interfaz).
-   Mantener `theme-color` del `index.html` y del manifiesto sincronizado
    con `primary`.

### 5.8 Modo oscuro

Implementar modo claro y modo oscuro coherentes con la paleta turquesa.

-   Configurar el modo oscuro por clase en Tailwind (v4:
    `@custom-variant dark (&:where(.dark, .dark *));` · v3:
    `darkMode: 'class'`), aplicando la clase `dark` sobre `<html>`.
-   Ofrecer tres opciones: **claro**, **oscuro** y **sistema**. Por
    defecto respetar `prefers-color-scheme` del sistema operativo.
-   Proporcionar un interruptor accesible (botón con `aria-label` y
    estado visible) en la barra de navegación.
-   Persistir la preferencia en `localStorage` (no es dato sensible) y
    aplicarla con un script mínimo en `index.html` **antes** de montar
    React, para evitar el parpadeo de tema incorrecto (FOUC).
-   Encapsular la lógica en un hook/contexto (`useTheme`) y no manipular
    el DOM desde componentes individuales.
-   Definir los colores de superficie como tokens semánticos
    (`background`, `surface`, `surface-alt`, `border`, `text`,
    `text-muted`) que cambien de valor según el tema, en lugar de
    duplicar clases `dark:` en cada componente.

Tokens del modo oscuro (fondos neutros con matiz turquesa, no negro
puro):

  -----------------------------------------------------------------------
  Token               Claro       Oscuro      Uso
  ------------------- ----------- ----------- ---------------------------
  `background`        `#f8fafc`   `#0a1a1a`   Fondo de la aplicación

  `surface`           `#ffffff`   `#102626`   Tarjetas, modales, tablas

  `surface-alt`       `#f1f5f9`   `#163333`   Filas alternas, inputs,
                                              hover de filas

  `border`            `#e2e8f0`   `#1f4040`   Divisores decorativos

  `border-input`      `#64748b`   `#5b8a86`   Borde de campos de
                                              formulario (≥ 3:1)

  `text`              `#1e293b`   `#e2f1f0`   Texto principal

  `text-muted`        `#64748b`   `#94b8b5`   Texto secundario

  `primary`           `#20b2aa`   `#20b2aa`   Marca (se mantiene)

  `primary-hover`     `#008080`   `#40d9d8`   Hover (en oscuro se aclara
                                              en lugar de oscurecer)

  `primary-fg`        `#ffffff`\* `#042f2e`   Texto sobre botón primario

  `link`              `#008080`   `#5dc1b9`   Enlaces y texto de marca

  `ring`              `#20b2aa`   `#40d9d8`   Anillo de foco
  -----------------------------------------------------------------------

\* En modo claro, el texto blanco solo se usa sobre `#008080` (ver
5.7).

-   Estados en oscuro: usar fondos translúcidos (`red-500/15`,
    `amber-500/15`, `green-500/15`, `sky-500/15`) con texto `300`/`400`
    de la misma familia.
-   Gradientes de marca en oscuro: `#005954 → #20b2aa`; reducir
    opacidad de fondos `primary-pale` (`/10` en lugar de `/30`).
-   Sombras: en oscuro reemplazar sombras por bordes sutiles o
    elevación mediante `surface`/`surface-alt`.
-   Imágenes, iconos SVG y gráficos deben usar `currentColor` o tokens
    para adaptarse al tema.
-   Verificar contraste WCAG AA en ambos temas y probar con Vitest que
    el hook de tema aplica la clase y persiste la preferencia.

## 6. Seguridad integral

-   Validar y autorizar todas las operaciones en el backend.
-   Utilizar Laravel Sanctum de acuerdo con el mecanismo de
    autenticación seleccionado.
-   Configurar CORS para los dominios autorizados.
-   Proteger credenciales y secretos mediante variables de entorno.
-   Prevenir inyección SQL mediante Eloquent y consultas parametrizadas.
-   Controlar asignación masiva con `$fillable` o `$guarded`.
-   Aplicar controles de autorización a nivel de recurso cuando sea
    necesario.
-   Evitar exposición de datos sensibles en logs, respuestas y
    almacenamiento del navegador.
-   Aplicar HTTPS en los entornos desplegados.
-   Revisar las dependencias y mantenerlas actualizadas.

## 7. Escalabilidad y mantenibilidad

-   Diseñar módulos con responsabilidades delimitadas.
-   Aplicar bajo acoplamiento y alta cohesión.
-   Separar lógica de negocio, persistencia, transporte HTTP e interfaz
    de usuario.
-   Utilizar contratos e interfaces cuando faciliten sustituir
    implementaciones o probar componentes.
-   Evitar abstracciones prematuras y sobrearquitectura.
-   Mantener convenciones de nombres y formato consistentes.
-   Documentar decisiones técnicas, reglas de negocio y endpoints
    relevantes.
-   Facilitar la incorporación de nuevas funcionalidades sin afectar
    innecesariamente las existentes.
-   Mantener frontend y backend independientes, pero con contratos de
    API estables y documentados.

## 8. Pruebas y calidad

### Backend

-   Implementar pruebas unitarias para lógica de negocio aislable.
-   Implementar pruebas de integración o Feature Tests para endpoints.
-   Probar validaciones, autenticación, autorización y middleware.
-   Probar relaciones, restricciones y migraciones.
-   Verificar transacciones y rollback.
-   Probar errores y códigos HTTP.
-   Utilizar Pest o PHPUnit.

### Frontend

-   Probar componentes y formularios.
-   Verificar estados de carga, éxito y error.
-   Probar navegación y rutas protegidas.
-   Probar la integración con servicios y respuestas de API.
-   Utilizar Vitest y React Testing Library.

### Calidad estática

-   Configurar ESLint y Prettier en frontend.
-   Mantener tipado estricto de TypeScript.
-   Aplicar herramientas de análisis y formato apropiadas para PHP.
-   Corregir advertencias y errores relevantes antes de considerar
    terminada una funcionalidad.

## 9. Rendimiento y despliegue

-   Medir tiempos de respuesta de la API y rendimiento de las consultas.
-   Optimizar el tamaño y carga de recursos del frontend.
-   Utilizar compilaciones de producción de Vite.
-   Configurar correctamente variables de entorno por ambiente.
-   No subir archivos `.env`, credenciales ni secretos al control de
    versiones.
-   Separar configuración de desarrollo, pruebas y producción.
-   Documentar los requisitos de ejecución y despliegue.
-   Considerar registros, monitoreo y manejo de errores en producción.

## 10. Contenerización con Docker

Docker debe poder levantar el sistema completo (base de datos, backend
y frontend) con un solo comando, y también cada aplicación por separado,
incluida su reconstrucción independiente.

### 10.1 Estructura

``` text
proyecto/
├── docker-compose.yml        # Orquesta db, backend y frontend
├── .env.example              # Puertos, credenciales de ejemplo, URLs
├── backend/
│   ├── Dockerfile
│   └── .dockerignore
└── frontend/
    ├── Dockerfile
    └── .dockerignore
```

-   Cada aplicación tiene su **propio `Dockerfile`** dentro de su
    carpeta, de modo que pueda construirse y ejecutarse de forma
    independiente (`docker build ./backend`, `docker build ./frontend`).
-   `docker-compose.yml` en la raíz define los servicios:

| Servicio | Imagen | Función |
|---|---|---|
| `db` | `postgres` (versión fijada) | Base de datos, con extensión `btree_gist` |
| `backend` | `./backend` | API Laravel |
| `queue` | misma imagen que `backend` | `php artisan queue:work`: envío de correos |
| `scheduler` | misma imagen que `backend` | `php artisan schedule:work`: cancelación de pedidos sin pago, inasistencias, cierre diario |
| `frontend` | `./frontend` | React/Vite |
| `mailpit` | `axllent/mailpit` (versión fijada) | Captura los correos en local; bandeja web en `http://localhost:8025` |

-   `queue` y `scheduler` reutilizan la imagen del backend con otro
    comando: reconstruir el backend actualiza los tres
    (`docker compose up -d --build backend queue scheduler`).
-   Usar `.dockerignore` para excluir `node_modules`, `vendor`, `.env`,
    `dist`, logs y archivos de pruebas locales.

### 10.2 Comandos que deben funcionar

  -----------------------------------------------------------------------
  Acción                              Comando
  ----------------------------------- -----------------------------------
  Levantar todo                       `docker compose up -d`

  Levantar solo el backend (con su    `docker compose up -d backend`
  base de datos)                      

  Levantar solo el frontend           `docker compose up -d frontend`

  Reconstruir todo                    `docker compose up -d --build`

  Reconstruir solo el backend         `docker compose up -d --build backend`

  Reconstruir solo el frontend        `docker compose up -d --build frontend`

  Reconstruir sin caché un servicio   `docker compose build --no-cache <servicio>`

  Detener todo / un servicio          `docker compose down` ·
                                      `docker compose stop <servicio>`

  Ver logs de un servicio             `docker compose logs -f <servicio>`

  Migrar y poblar la BD               `docker compose exec backend php artisan migrate --seed`

  Levantar backend con colas y        `docker compose up -d backend queue scheduler mailpit`
  correos                             

  Ver correos enviados                Abrir `http://localhost:8025` (Mailpit)
  -----------------------------------------------------------------------

### 10.3 Reglas de los servicios

-   `backend` declara `depends_on: db` con `condition: service_healthy`;
    `db` define un `healthcheck` (`pg_isready`).
-   `frontend` **no** depende de `backend` en Compose, para poder
    levantarse y reconstruirse solo. La URL de la API se configura por
    variable de entorno (`VITE_API_URL`) y la interfaz debe mostrar un
    estado de error claro si la API no está disponible.
-   Reconstruir un servicio no debe reiniciar ni reconstruir los demás
    (no usar dependencias innecesarias entre servicios).
-   Los datos de PostgreSQL se guardan en un **volumen con nombre** para
    que sobrevivan a `down`/`up` y a reconstrucciones. Solo
    `docker compose down -v` los elimina, y debe documentarse como
    acción destructiva.
-   Credenciales, puertos y URLs se leen de variables de entorno
    (`.env`, no versionado; `.env.example`, versionado). No incluir
    secretos en las imágenes ni en los `Dockerfile`.
-   Puertos configurables mediante variables (por ejemplo
    `BACKEND_PORT`, `FRONTEND_PORT`, `DB_PORT`) con valores por defecto.
-   El contenedor del backend **no** ejecuta `migrate:fresh` ni seeders
    automáticamente al arrancar; las migraciones se ejecutan de forma
    explícita (comando de la tabla 10.2).
-   Desarrollo: montar el código como volumen (bind mount) para recarga
    en caliente (Vite HMR y cambios PHP sin reconstruir). Excluir
    `vendor` y `node_modules` del montaje mediante volúmenes anónimos.
-   Producción: usar `Dockerfile` multi-etapa. Frontend: compilar con
    Vite y servir `dist/` con un servidor estático (Nginx o Caddy) con
    *fallback* a `index.html` para React Router. Backend: imagen
    PHP-FPM con extensiones `pdo_pgsql`, Composer sin dependencias de
    desarrollo y cachés de Laravel (`config:cache`, `route:cache`).
-   Fijar versiones de las imágenes base (por ejemplo `postgres:16`,
    `php:8.3-fpm`, `node:22-alpine`); no usar `latest`.
-   Los contenedores corren con un usuario no root cuando la imagen lo
    permita.
-   Documentar en el README todos los comandos de 10.2 y el flujo de
    primera instalación.

## 11. Proceso de trabajo solicitado a la IA

Antes de escribir código:

1.  Analiza el problema, los requerimientos funcionales y los flujos de
    trabajo.
2.  Identifica actores, entidades, reglas de negocio, estados y
    permisos.
3.  Señala requisitos ambiguos y solicita aclaraciones; no inventes
    reglas de negocio.
4.  Propón el diseño de la base de datos PostgreSQL y justifica su
    normalización.
5.  Identifica las relaciones Eloquent, restricciones, índices y
    transacciones necesarias.
6.  Propón la arquitectura y estructura de carpetas del backend Laravel.
7.  Propón la arquitectura y estructura de carpetas del frontend React.
8.  Define los endpoints REST, métodos HTTP, parámetros, respuestas y
    errores.
9.  Define el mecanismo de autenticación y autorización con Sanctum.
10. Identifica middleware, validaciones y riesgos de seguridad.
11. Propón una estrategia de pruebas y optimización.

Después de recibir aprobación del diseño:

1.  Configura los proyectos backend y frontend, sus `Dockerfile` y el
    `docker-compose.yml` (sección 10).
2.  Implementa las migraciones, modelos, relaciones, factories y
    seeders.
3.  Implementa los endpoints, validaciones, servicios, transacciones y
    middleware.
4.  Implementa la interfaz React con la paleta turquesa y el modo
    oscuro (secciones 5.7 y 5.8), los formularios y la integración con
    la API.
5.  Incorpora pruebas automatizadas.
6.  Ejecuta las migraciones, seeders, pruebas y verificaciones
    disponibles.
7.  Corrige errores y documenta cómo instalar y ejecutar el sistema.

## 12. Criterios de aceptación

El trabajo se considerará completo cuando:

-   El backend Laravel y el frontend React funcionen como aplicaciones
    independientes.
-   React se comunique correctamente con Laravel mediante API REST.
-   Laravel utilice PostgreSQL mediante Eloquent ORM.
-   Las migraciones creen correctamente la estructura de la base de
    datos desde una instalación limpia.
-   Los seeders permitan cargar datos iniciales coherentes.
-   Las relaciones y restricciones mantengan la integridad de los datos.
-   Las validaciones se ejecuten en backend y frontend, manteniendo al
    backend como autoridad.
-   Las operaciones de varias etapas utilicen transacciones cuando
    corresponda.
-   Los errores se gestionen sin exponer información sensible.
-   La autenticación, autorización y middleware protejan las rutas.
-   Los roles Visitante, Cliente, Operador, Supervisor, Administrador y
    Superadmin funcionen según la matriz 4.9.4, con pruebas que demuestren que
    ningún rol accede a operaciones o recursos no autorizados.
-   El código respete convenciones de nombres, separación de
    responsabilidades, bajo acoplamiento y alta cohesión.
-   Existan pruebas para los flujos principales y escenarios de error.
-   Se documenten los comandos de instalación, configuración, migración,
    seed y ejecución.
-   `docker compose up -d` levante base de datos, backend, colas,
    scheduler, Mailpit y frontend funcionando en conjunto.
-   Ninguna empresa pueda ver, listar ni modificar datos de otra, con
    pruebas automatizadas de aislamiento; solo el Superadmin accede a
    todas las empresas.
-   Los flujos de pedido, pago y reserva respeten las transiciones de la
    sección 1.3 y el horario de atención de cada empresa (sección 1.4).
-   Los correos de la sección 1.6 se envíen por cola y se vean en
    Mailpit.
-   Dos reservas simultáneas no obtengan la misma mesa y dos pedidos
    simultáneos no dejen stock negativo.
-   Backend y frontend puedan levantarse y reconstruirse por separado
    (`docker compose up -d --build backend` / `frontend`) sin afectar al
    otro servicio ni perder los datos de PostgreSQL.
-   La interfaz use la paleta turquesa definida como tokens de Tailwind,
    sin colores hexadecimales repetidos en los componentes.
-   El modo oscuro funcione en todas las pantallas, respete la
    preferencia del sistema, se pueda cambiar manualmente, persista
    entre visitas y cumpla contraste WCAG AA.

## 13. Restricciones y consideraciones finales

-   No generar toda la aplicación sin analizar previamente los
    requerimientos.
-   No inventar funcionalidades, actores ni reglas de negocio.
-   No introducir patrones, librerías o servicios externos sin
    justificar su utilidad.
-   No duplicar la lógica de negocio entre frontend y backend.
-   No considerar las validaciones del frontend como sustituto de las
    validaciones del backend.
-   No afirmar que una funcionalidad está probada si no se ejecutaron
    las pruebas correspondientes.
-   Verificar la compatibilidad de las versiones de PHP, Laravel,
    Node.js, React, TypeScript y dependencias.
-   Explicar las decisiones técnicas importantes y entregar código
    completo, coherente y ejecutable.

**Resultado esperado:** una aplicación web funcional con frontend
React + TypeScript y backend Laravel, conectados mediante API REST,
utilizando PostgreSQL y Eloquent ORM, orquestada con Docker Compose
(completa o por servicio) y con interfaz turquesa en modo claro y
oscuro. La solución debe ser segura,
normalizada, escalable y mantenible, con migraciones, seeders,
validaciones, transacciones, manejo de errores, middleware, pruebas y
documentación.
