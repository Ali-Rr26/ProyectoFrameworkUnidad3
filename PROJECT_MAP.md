# PROJECT MAP — Plataforma Cafeterías

> Mapa arquitectónico del repositorio. Leer **este archivo antes de explorar código**.
> Plataforma multiempresa de pedidos y reservas para cafeterías-restaurantes.
> Asignatura: Framework y Programación Web (UPSE, 7.º semestre) — Práctica 3.
>
> **Papel de cada documento:** este mapa dice *dónde está cada cosa*;
> `REQUIREMENTS_CHECKLIST.md` el *avance*; `ANALISIS_FUNCIONAL.md` *qué falta y por
> qué*; `PLAN_IMPLEMENTACION.md` el *orden de trabajo*; la especificación *qué se
> construye*; `reglas/` *cómo se construye*.
>
> Convención: dominio en español (`Pedido`, `empresa_id`), términos del framework en
> inglés (`Controller`, `useQuery`); textos para personas en español formal (usted).
>
> Actualizado contra el código al cierre de la **Fase 1** — 2026-12-04.

## Visión general

```
Navegador ──► React SPA (Vite :5173)
                 │  /api, /sanctum (proxy de Vite → mismo origen, cookies de Sanctum)
                 ▼
              Laravel 13 API (:8000) ──Eloquent──► PostgreSQL 17 (host :5433)
                 │
                 ├── queue      (php artisan queue:work)  ──► correos ──► Mailpit (:8025)
                 └── scheduler  (php artisan schedule:work)
```

Todo corre en Docker Compose (solo local). Cada servicio se levanta y reconstruye por
separado (`README.md`).

## Documentos raíz

| Archivo | Contenido |
|---|---|
| `PROJECT_MAP.md` | Este archivo. |
| `REQUIREMENTS_CHECKLIST.md` | Avance verificable por fase (fuente de verdad del progreso). |
| `ANALISIS_FUNCIONAL.md` | Brecha entre lo construido y lo que exige la especificación. |
| `PLAN_IMPLEMENTACION.md` | Decisiones tomadas, fases, recomendaciones de producción. |
| `especificaciones_fullstack_laravel_react_postgresql.md` | Requisitos funcionales y técnicos (dominio, estados, roles, multiempresa, paleta, Docker). |
| `reglas/` | Reglas obligatorias de desarrollo (índice en `reglas/README.md`). |
| `CLAUDE.md` | Punto de entrada para agentes: remite a `reglas/`. |
| `README.md` | Instalación y comandos. |
| `docker-compose.yml`, `.env.example` | Orquestación local y sus variables (puertos, credenciales de la base). |

---

## backend/ — API REST (Laravel)

Stack: PHP 8.4 (contenedor; `config.platform.php = 8.4.0`) + Laravel 13 + Sanctum 4 +
PostgreSQL 17. Calidad: Pint, Larastan nivel 6, PHPUnit 12.
Comandos (desde la raíz): `docker compose exec backend php artisan …` ·
`composer lint` · `composer analyse` · `php artisan test`.

| Ruta | Responsabilidad |
|---|---|
| `bootstrap/app.php` | Rutas `web`, `api`, `console` y salud `/up`; errores en JSON para `api/*`. Aquí se registrarán `statefulApi()`, los alias de middleware y los limitadores (`reglas/05`). |
| `routes/api.php` | `GET /api/health`. |
| `routes/web.php` | `GET /` → JSON con nombre y URL de la API (el backend no sirve vistas). |
| `routes/console.php` | Comandos y tareas programadas (vacío por ahora). |
| `app/Http/Controllers/HealthController.php` | `GET /api/health`: `select 1` a PostgreSQL → `200 ok` o `503 degraded`, sin exponer el error. |
| `app/Models/User.php` | Modelo por defecto de Laravel (se rehace en la Fase 2: rol, empresa, `uuid`, `HasApiTokens`). |
| `app/Providers/AppServiceProvider.php` | Vacío (aquí irán Gates, `RateLimiter::for()`, `preventLazyLoading`). |
| `config/cors.php` | Orígenes desde `FRONTEND_URL`; `supports_credentials = true`. |
| `config/*.php` | Configuración estándar de Laravel (sesión, cola y caché en base de datos). |
| `database/migrations/0001_01_01_000000…000002` | `users`, `password_reset_tokens`, `sessions`, `cache`, `jobs`, `failed_jobs`. |
| `database/migrations/0001_01_01_000003_enable_postgres_extensions.php` | Extensión `btree_gist` (para `EXCLUDE` de reservas). |
| `database/migrations/2026_12_04_…_personal_access_tokens` | Tokens de Sanctum. |
| `database/factories/UserFactory.php`, `seeders/DatabaseSeeder.php` | Por defecto de Laravel (se reemplazan en la Fase 2). |
| `tests/Feature/HealthTest.php` | `/api/health` y `/up`. |
| `phpunit.xml` | Pruebas contra PostgreSQL real, base `cafeterias_test`. |
| `pint.json`, `phpstan.neon` | Estilo (preset laravel) y análisis estático (nivel 6). |
| `Dockerfile` | Multi-etapa: `base` (PHP-FPM 8.4 + `pdo_pgsql`, `intl`, `zip`, `bcmath`, `pcntl`, `opcache`), `dev` (`artisan serve --no-reload`, 4 workers, usuario `app`), `prod` (Composer sin dev, OPcache, PHP-FPM, `www-data`). |
| `docker/entrypoint.sh` | Solo el contenedor `backend` (`BOOTSTRAP=true`) crea `.env`, ejecuta `composer install` y genera `APP_KEY`; `queue` y `scheduler` esperan a `vendor/`. **Nunca migra.** |
| `docker/php/dev.ini`, `prod.ini` | Ajustes de PHP por etapa. |
| `.env.example` | Variables del backend (en Docker, Compose sobrescribe `DB_*`, `MAIL_*`, `APP_URL`, `FRONTEND_URL`). |

Estructura destino de `app/` (por dominio): `reglas/03-backend-laravel.md`.

## frontend/ — SPA (React)

Stack: React 19 + TypeScript 6.0 (fijado: `typescript-eslint` no soporta TS 7) +
Vite 8 + Tailwind CSS 4 + React Router 8 + TanStack Query 5 + Axios + React Hook Form +
Zod 4. Pruebas: Vitest 5 + Testing Library. Calidad: ESLint (typescript-eslint
`strict`) + Prettier.
Comandos: `npm run dev | build | test | lint | typecheck | format | format:check`.

| Ruta (`src/`) | Responsabilidad |
|---|---|
| `main.tsx` | Monta React con `QueryClientProvider` (`staleTime` 30 s, sin refetch al enfocar). |
| `App.tsx` | Página temporal de la Fase 1: título y `SystemStatus`. Será el router en la Fase 7. |
| `index.css` | Tailwind + tokens `@theme` de la paleta turquesa (`primary`, `primary-hover`, …). Tokens semánticos y modo oscuro: Fase 6. |
| `services/api.ts` | Cliente Axios único: `baseURL` `${VITE_API_URL}/api`, `withCredentials`, `withXSRFToken`, timeout 15 s. |
| `services/health.service.ts` | `getHealth()` → `GET /api/health`. |
| `features/health/hooks/useHealth.ts` | `useQuery` con `QUERY_KEYS.health`. |
| `features/health/SystemStatus.tsx` (+ `.test.tsx`) | Estado de API y base: cargando, error con "Reintentar", contenido. |
| `constants/query-keys.constants.ts` | `QUERY_KEYS`. |
| `constants/messages.constants.ts` | `MESSAGES` (español formal). |
| `test/setup.ts` | `jest-dom` + limpieza tras cada prueba. |
| `vite-env.d.ts` | Tipado de `VITE_API_URL`. |

| Archivo (raíz de `frontend/`) | Responsabilidad |
|---|---|
| `vite.config.ts` | Plugins React + Tailwind; servidor `:5173` con proxy `/api` y `/sanctum` → `API_PROXY_TARGET`; *polling* si `VITE_USE_POLLING=true`; configuración de Vitest (`jsdom`). |
| `eslint.config.js`, `.prettierrc.json` | Reglas de lint (prohíbe `any`, exige `import type`) y formato. |
| `index.html` | `lang="es"`, `theme-color` `#20b2aa`, título. |
| `Dockerfile` | `dev` (Vite, usuario `node`, `npm install` al arrancar), `build` (`npm ci` + `vite build`), `prod` (Nginx 1.29). |
| `docker/nginx.conf` | Producción: fallback a `index.html`, `/assets/` inmutable, `index.html` sin caché, gzip, cabeceras de seguridad. |

Estructura destino de `src/`: `reglas/06-frontend-react.md`.

## Docker

| Servicio | Puerto host | Notas |
|---|---|---|
| `db` | `5433` | `postgres:17-alpine`; volumen `db_data`; crea `cafeterias_test` en el primer arranque (`docker/postgres/init/`). |
| `backend` | `8000` | Healthcheck `GET /up`; volumen `backend_vendor`. |
| `queue` | — | Misma imagen que `backend`. |
| `scheduler` | — | Misma imagen que `backend`. |
| `frontend` | `5173` | Sin `depends_on`: se levanta solo; volumen `frontend_node_modules`. |
| `mailpit` | `8025` | `axllent/mailpit:v1.27`. |

## Endpoints

| Método y ruta | Acceso | Respuesta |
|---|---|---|
| `GET /api/health` | Público | `200 {status: "ok", database: "ok", time}` · `503 {status: "degraded", database: "unavailable"}` |
| `GET /up` | Público | Salud del framework (healthcheck de Docker). |
| `GET /` | Público | `{name, api}` |

Grupos de rutas previstos (`/api/auth`, `/api/public`, `/api/app`, `/api/cliente`,
`/api/plataforma`): `reglas/04-api-rest.md`.

## Datos y contratos clave

- Base: solo tablas del framework + `btree_gist`. Modelo de negocio: especificación §1.7–1.8 (Fases 2–5).
- Contrato de error definido en `reglas/04-api-rest.md` (`{message, code, errors?}`); aún no implementado.
- Sin usuarios ni datos de demostración todavía (Fase 2).

## Notas operativas

- Puertos: PostgreSQL en **5433** para no chocar con un PostgreSQL local en 5432.
- Windows: Vite usa *polling* en Docker; los scripts `.sh` deben tener finales de línea LF (`.gitattributes` lo fuerza).
- `backend/.env` se genera solo en el primer arranque; el `.env` raíz tiene la clave de la base (no versionado).
- `queue` reinicia en bucle si faltan las tablas `jobs`: ejecutar `php artisan migrate` tras la primera instalación.
- Repositorio git (rama `main`); el trabajo de cada fase va en ramas `feature/`, `fix/` o `chore/`.
- `.codegraph/` (índice local de CodeGraph) no se versiona.
