# 01 · Principios y atributos de calidad

Estas reglas traducen a decisiones de código lo que exige la especificación (§1 y §7):
seguridad, integridad de datos, rendimiento, escalabilidad, mantenibilidad, bajo
acoplamiento y alta cohesión.

## Principios obligatorios

| Principio | Cómo se aplica en este proyecto |
|-----------|---------------------------------|
| **SRP** (responsabilidad única) | Un controlador por recurso; un servicio por dominio (`PedidoService` no gestiona reservas); un componente React hace una cosa |
| **OCP** (abierto/cerrado) | Variaciones por estrategia, no por `if` crecientes: `PasarelaPago` con implementaciones intercambiables; variantes de UI por props |
| **LSP / ISP** | Interfaces pequeñas y solo cuando hay dos implementaciones reales o una prevista en la especificación (`PasarelaPago`) |
| **DIP** (inversión de dependencias) | Las clases reciben sus dependencias por constructor (contenedor de Laravel); nunca `new Servicio()` dentro de otra clase |
| **DRY** | Ninguna regla, constante, componente o consulta se escribe dos veces (ver «Sin duplicación») |
| **KISS / YAGNI** | Nada "por si acaso": sin repositorios sobre Eloquent, sin interfaces de una sola implementación, sin capas vacías |

## Bajo acoplamiento

- Backend y frontend solo se conocen por el contrato de la API ([04](04-api-rest.md)).
- Un dominio no modifica tablas de otro directamente: llama a su servicio. Ejemplo:
  `PedidoService` no descuenta stock con `Producto::update()`, llama a
  `InventarioService::descontar()`.
- Efectos secundarios entre dominios (enviar correo al confirmar un pedido, registrar
  auditoría) con **eventos y listeners** de Laravel, no con llamadas directas desde el
  servicio que origina el cambio.
- En el frontend, un `feature` no importa componentes internos de otro `feature`;
  lo compartido sube a `components/ui` o `hooks/`.
- Configuración que cambia por entorno o por empresa nunca va en el código: `.env`,
  `config/` o tabla `configuraciones`.

## Alta cohesión

- Código organizado **por dominio** (`Pedidos`, `Reservas`, `Pagos`, `Catalogo`,
  `Empresas`, `Usuarios`), no por tipo técnico disperso.
- Todo lo de un dominio (servicio, request, policy, resource, enum, componentes, hooks,
  esquemas) se encuentra por el nombre del dominio.
- Una clase o componente cuyos métodos no comparten datos se divide.

## Escalabilidad

- La API no guarda estado en memoria del proceso: sesión, caché y colas en la base de
  datos (Redis cuando se justifique) → se pueden ejecutar varias instancias.
- Listados siempre paginados; trabajos lentos (correos, reportes) en cola.
- Agregar una empresa no requiere código ni despliegue: solo datos.
- Agregar un método de pago, un rol o un estado se hace extendiendo un enum o una
  implementación, sin reescribir los flujos existentes.

## Mantenibilidad

- Nombres que expresan el negocio (`confirmar()`, `cancelarPorFaltaDePago()`).
- Archivos cortos: máximo **300 líneas** por componente React y **400** por clase PHP.
- Comentarios solo para el **por qué**, nunca para repetir el **qué**.
- Toda regla de negocio tiene una prueba que la documenta.

## Sin duplicación (regla explícita del responsable)

- **Prohibido crear componentes, servicios, hooks, helpers, constantes o estilos
  redundantes.** Antes de crear uno, buscar por nombre y función en el proyecto.
- Si existe algo parecido, se reutiliza o se generaliza con parámetros/props.
- Lógica repetida dos veces se extrae.

## Constantes en lugar de valores quemados

Rutas, claves de consulta, permisos, estados, códigos de error, límites y mensajes
reutilizados viven en un solo lugar:

- Backend: enums PHP (`app/Enums/`) y `config/`.
- Frontend: `src/constants/*.constants.ts`.

## Idioma

- Textos para personas (interfaz, errores de la API, correos, documentación): español
  neutro, formal, **usted**. Sin tuteo ni voseo.
- Código: dominio en español (`Pedido`, `empresa_id`); términos del framework en
  inglés (`Controller`, `Policy`, `useQuery`).

## Seguridad y datos

- Credenciales solo en `.env` (no versionado); se versiona `.env.example`.
- Solo datos ficticios en seeders, pruebas y documentación.
- El backend es la única autoridad: validación, permisos, empresa y estados se
  verifican en el servidor.

## Dependencias y archivos

- No se agrega una librería sin justificar qué no cubre el stack aprobado
  (especificación §2) y sin aprobación.
- No se crean archivos de un solo uso (informes, resúmenes); se mantiene al día la
  documentación permanente (especificación, plan, reglas, README).
- Al terminar se elimina lo que quedó sin uso (archivos, imports, rutas, `console.log`,
  `dd()`), verificando antes sus referencias.
