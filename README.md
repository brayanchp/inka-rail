# Football Hub · Prueba técnica Senior Full Stack (Inca Rail)

[![CI](https://github.com/brayanchp/inka-rail/actions/workflows/ci.yml/badge.svg)](https://github.com/brayanchp/inka-rail/actions/workflows/ci.yml)

Plataforma interna para consultar ligas, equipos y jugadores de [football-data.org](https://www.football-data.org), guardando una copia propia de lo que se consulta y controlando qué puede hacer cada persona según su rol.

- **Backend:** API REST en Laravel 13 (PHP 8.5) con Laravel Passport, roles y permisos, y datos en PostgreSQL con Eloquent.
- **Frontend:** SPA en Vue 3 con TypeScript, Vue Router, Pinia y CASL.
- **Infraestructura:** Docker Compose. Un solo comando levanta todo.

---

## Índice

1. [Cómo ejecutar el proyecto](#1-cómo-ejecutar-el-proyecto)
2. [Usuarios de prueba](#2-usuarios-de-prueba)
3. [Arquitectura](#3-arquitectura)
4. [El límite de 10 peticiones por minuto](#4-el-límite-de-10-peticiones-por-minuto)
5. [API](#5-api)
6. [Usuarios, roles y permisos](#6-usuarios-roles-y-permisos)
7. [Frontend](#7-frontend)
8. [Pruebas](#8-pruebas)
9. [Decisiones de arquitectura](#9-decisiones-de-arquitectura)
10. [Supuestos](#10-supuestos)
11. [Pendientes y mejoras](#11-pendientes-y-mejoras)
12. [Opcionales realizados](#12-opcionales-realizados)

---

## 1. Cómo ejecutar el proyecto

### Requisitos

- Docker Desktop (o Docker Engine + Compose v2).
- Puertos libres: `8000` (API), `5173` (SPA), `5433` (PostgreSQL) y `5050` (pgAdmin).
- Un token gratuito de football-data.org: <https://www.football-data.org/client/register>.

No hace falta tener PHP, Composer ni Node instalados en la máquina.

### Pasos

```bash
# 1. Clonar
git clone https://github.com/brayanchp/inka-rail.git
cd inka-rail

# 2. Variables de Docker (base de datos, pgAdmin, URL de la API para la SPA)
cp .env.example .env

# 3. Variables de Laravel: aquí va el token de football-data
cp backend/.env.example backend/.env
#    editar backend/.env  ->  FOOTBALL_DATA_TOKEN=tu_token

# 4. Levantar todo
docker compose up -d --build
```

La primera vez tarda unos minutos porque instala las dependencias. El contenedor `app` hace todo lo demás solo, sin pasos manuales:

- `composer install`
- genera `APP_KEY` y las claves de Passport
- corre las migraciones
- crea el cliente de Passport (dentro de una migración)
- corre los seeders de roles y usuarios

El contenedor `frontend` ejecuta `npm install` y arranca Vite. Para ver el avance:

```bash
docker compose logs -f app frontend
```

| Servicio | URL |
|---|---|
| SPA | <http://localhost:5173> |
| API | <http://localhost:8000> (salud: `/up`) |
| pgAdmin | <http://localhost:5050> (contraseña de la base: `secret`) |
| PostgreSQL | `localhost:5433`, base/usuario `inkarail` y contraseña `secret` |

> **Si agregas o cambias el token con el proyecto ya levantado**, la API lo toma de inmediato. El worker de la cola necesita reiniciarse: `docker compose restart queue`.

### Contenedores

| Servicio | Qué hace |
|---|---|
| `app` | PHP 8.5-FPM con Laravel. Su entrypoint prepara la aplicación (`docker/backend/entrypoint.sh`). |
| `nginx` | Servidor web delante de PHP-FPM. |
| `queue` | `php artisan queue:work`: completa los dorsales en segundo plano (ver [sección 4](#4-el-límite-de-10-peticiones-por-minuto)). |
| `db` | PostgreSQL 17. |
| `pgadmin` | Cliente web de la base, con el servidor ya registrado. |
| `frontend` | Node 22 con Vite (servidor de desarrollo). |

### Variables de entorno

**`backend/.env`** (Laravel). Las importantes, todas documentadas en `backend/.env.example`:

| Variable | Valor por defecto | Para qué |
|---|---|---|
| `FOOTBALL_DATA_TOKEN` | *(vacío)* | Token de football-data.org. **Nunca se sube al repositorio.** |
| `FOOTBALL_DATA_REQUESTS_PER_MINUTE` | `9` | Tope propio, por debajo de los 10 del plan gratuito. |
| `FOOTBALL_DATA_RESERVED_FOR_USERS` | `3` | Peticiones por minuto que los procesos en segundo plano nunca usan. |
| `FOOTBALL_DATA_SYNC_TTL_MINUTES` | `1440` | Cuánto tiempo se considera vigente la copia local (24 h). |
| `AUTH_TOKEN_TTL_MINUTES` | `480` | Duración del token de acceso (8 h). |
| `AUTH_LOGIN_ATTEMPTS_PER_MINUTE` | `5` | Intentos de login por correo e IP antes de responder 429. |
| `CORS_ALLOWED_ORIGINS` | `http://localhost:5173` | Origen permitido para la SPA. |
| `APP_LOCALE` | `es` | Mensajes de validación en español. |

**`.env` de la raíz** (Docker Compose): credenciales de PostgreSQL y pgAdmin, y `VITE_API_URL`.

### Comandos útiles

```bash
docker compose exec app php artisan test                      # pruebas del backend
docker compose exec app vendor/bin/pint --test                # estilo de código PHP
docker compose exec frontend npm run type-check               # tipos de TypeScript
docker compose exec frontend npm run lint                     # ESLint + oxlint
docker compose exec frontend npm run build                    # build de producción de la SPA
docker compose exec app php artisan football:sync-player-details   # encolar la sincronización de dorsales
docker compose logs -f queue                                  # ver el trabajo en segundo plano
```

---

## 2. Usuarios de prueba

Se crean con los seeders en cada arranque. El seeder es idempotente: si ya existen, no se duplican.

| Correo | Contraseña | Rol | Qué puede hacer |
|---|---|---|---|
| `admin@inkarail.test` | `password` | Administrador | Todo: importar competiciones y gestionar usuarios, roles y permisos. |
| `viewer@inkarail.test` | `password` | Consulta | Ver competiciones, equipos y jugadores ya guardados. No importa ni administra. |

---

## 3. Arquitectura

### Diagrama general

![Arquitectura general](docs/arquitectura.png)

*Fuente editable: [`docs/arquitectura.mmd`](docs/arquitectura.mmd) (Mermaid). Versión vectorial: [`docs/arquitectura.svg`](docs/arquitectura.svg).*

- **El recorrido de una petición:**
  - La SPA llama a la API con un token Bearer emitido por **Passport**.
  - Cada ruta pasa por `auth:api` y por el permiso que exige.
  - Ningún módulo habla directo con football-data: todo pasa por `FootballDataClient` y su **rate limiter**.
- **La copia local manda:** PostgreSQL es la fuente para responder, y football-data solo se consulta cuando la copia venció.
- **Segundo plano:** el **worker** de la cola completa los dorsales con menor prioridad, así que nunca le quita cupo a un usuario.

### Capas de cada módulo

![Capas del backend](docs/capas-backend.png)

*Fuente: [`docs/capas-backend.mmd`](docs/capas-backend.mmd).*

El backend está dividido en tres módulos (`app/Modules/Auth`, `Access` y `Football`) más un núcleo compartido (`app/Shared`).

- **Mismas cuatro capas en cada módulo:**
  - `Presentation`: controllers delgados, Form Requests y Resources.
  - `Application`: casos de uso.
  - `Domain`: contratos, DTOs, enums, eventos y excepciones de negocio.
  - `Infrastructure`: Eloquent, repositorios, el cliente HTTP, jobs, migraciones y el provider.
- **Hacia dónde apuntan las dependencias:** los casos de uso dependen solo de **interfaces** del dominio, y cada `ServiceProvider` decide qué implementación se inyecta.
- **Autonomía de cada módulo:** registra sus propias rutas y migraciones a través de `ModuleServiceProvider`, sin tocar `routes/` ni `database/`.

### Importación de una liga (secuencia)

![Flujo de importación](docs/flujo-importacion.png)

*Fuente: [`docs/flujo-importacion.mmd`](docs/flujo-importacion.mmd).*

Muestra qué pasa en `GET /competitions/{id}` en cada escenario: copia vigente, sin cupo, con cupo, o football-data caído. También la sincronización de dorsales en segundo plano.

### Modelo de datos

![Modelo de datos](docs/modelo-datos.png)

*Fuente: [`docs/modelo-datos.mmd`](docs/modelo-datos.mmd).*

- **Ids como claves:** competiciones, equipos y jugadores usan como **clave primaria el id de football-data**. Por eso importar la misma liga dos veces actualiza los registros en lugar de duplicarlos.
- **Equipos en varias ligas:** un equipo puede estar en varias competiciones (`competition_team`), por ejemplo en la Premier League y en la Champions.
- **Jugadores que dejan el club:** un jugador que ya no aparece en el plantel se conserva, pero con `team_id = null`.

### Estructura del repositorio

```
├── compose.yml                 Docker Compose (app, nginx, queue, db, pgadmin, frontend)
├── docker/                     Dockerfiles, entrypoint, nginx y pgAdmin
├── docs/                       Diagramas (.mmd editable + .png/.svg)
├── backend/                    API Laravel
│   ├── app/Shared/             Excepciones base, formato de error, provider base de módulos
│   ├── app/Modules/Auth/       Login, logout y perfil (Passport)
│   ├── app/Modules/Access/     Usuarios, roles y permisos
│   ├── app/Modules/Football/   Competiciones, equipos, jugadores y football-data
│   ├── lang/es/                Mensajes de validación
│   └── tests/                  Unit + Feature
└── frontend/                   SPA Vue 3
    └── src/
        ├── shared/             Cliente HTTP, ACL (CASL), layouts y componentes reutilizables
        └── modules/            auth · access · football · dashboard
```

---

## 4. El límite de 10 peticiones por minuto

El plan gratuito permite **10 peticiones por minuto**. La solución combina cinco medidas. Ninguna basta por sí sola, pero juntas hacen que la API **siga respondiendo aunque football-data no tenga cupo o esté caído**.

### 4.1 Primero la copia local

- Todo lo que se consulta se guarda en PostgreSQL. `GET /team`, `GET /team/{id}` y `GET /players` **nunca** llaman a football-data, así que funcionan siempre.
- `GET /competitions` y `GET /competitions/{id}` solo llaman al proveedor si la copia tiene más de **24 h** (configurable con `FOOTBALL_DATA_SYNC_TTL_MINUTES`). Los datos de ligas y planteles cambian poco, así que la gran mayoría de las consultas no gastan cuota.
- Importar una liga completa (equipos y planteles) cuesta **una sola petición**: `/competitions/{id}/teams`.

### 4.2 Un contador propio, por debajo del límite real

- `FootballDataRateLimiter` cuenta las peticiones en una ventana de 60 segundos y corta en **9**, dejando un margen de seguridad.
- El contador vive en la caché compartida, así que vale para todos los procesos PHP y para el worker.
- Cuando no queda cupo, **no espera ni bloquea al usuario**: falla de inmediato con un error de dominio que incluye cuántos segundos faltan.

### 4.3 Se obedece al proveedor

- Después de cada respuesta se leen `X-RequestsAvailable` y `X-RequestCounter-Reset`. Si football-data dice que no queda nada, todas las llamadas se bloquean hasta su reinicio.
- Si alguna vez responde 429, se respeta su tiempo de espera. Así nunca se insiste contra un 429.

### 4.4 Si no hay cupo o el proveedor falla, se usa lo guardado

| Situación | Respuesta |
|---|---|
| Hay copia guardada (aunque esté vencida) | `200` con los datos y `meta.stale: true`, más el motivo en `meta.warning`. La SPA muestra «Mostramos los datos guardados el…». |
| Nunca se importó y no hay cupo | `429` con `Retry-After`. La SPA muestra una cuenta regresiva antes de permitir reintentar. |
| Nunca se importó y football-data está caído | `503` `external_service_unavailable`. |

Cada respuesta de competiciones indica su origen:

```json
"meta": { "source": "database", "synced_at": "2026-12-05T23:18:13+00:00", "stale": false, "warning": null }
```

### 4.5 El trabajo pesado va en segundo plano y con menor prioridad

- **El problema:** el plan gratuito **no incluye el número de camiseta** en los planteles. Solo lo trae `/persons/{id}`, a razón de **una petición por jugador**: unas 550 por liga.
- **Cómo se resuelve:**
  - Al importar una liga se emite el evento `CompetitionImported`.
  - Su listener encola `SyncPlayerDetailsJob`, que trae los dorsales en lotes.
  - El job usa el mismo limitador con **prioridad baja**: como máximo 6 por minuto, y las otras **3 quedan reservadas para los usuarios**.
  - Cuando el cupo se acaba, el job se reprograma para cuando vuelva a haber.
- **Es único:** un solo job procesa todo lo pendiente.
- **Es resistente a reimportaciones:** volver a importar no borra los dorsales ya obtenidos.
- **Lo que ve el usuario:** mientras tanto, la SPA muestra «—» en el dorsal, con una nota de que se está completando.

**Por qué esta combinación y no otra.** Encolar todas las peticiones de los usuarios habría hecho esperar a quien abre una pantalla. Solo cachear no resuelve la primera consulta ni el caso de la API caída. Servir desde la base cuando se puede, limitar antes de llegar al límite y dejar a la cola lo que es caro pero no urgente responde rápido a las personas y nunca rompe la API.

---

## 5. API

Todas las rutas, salvo `POST /login`, requieren `Authorization: Bearer <token>`. Las rutas no llevan el prefijo `/api`, para respetar exactamente las del enunciado.

### Autenticación

| Método | Ruta | Descripción |
|---|---|---|
| `POST` | `/login` | `{ email, password }` → `access_token`, `expires_at` y el usuario con `roles`, `permissions` y `abilities` (formato CASL). Máximo 5 intentos por minuto. |
| `POST` | `/logout` | Revoca el token actual (`204`). |
| `GET` | `/me` | Usuario autenticado, con sus permisos y reglas CASL. |

### Fútbol (los cinco endpoints del enunciado)

| Método | Ruta | Permiso | Descripción |
|---|---|---|---|
| `GET` | `/competitions` | `competitions.view` | Todas las ligas disponibles, con `meta` de origen. |
| `GET` | `/competitions/{competition_id}` | `competitions.import` | Detalle de una liga y sus equipos. **Al consultarla se guardan sus equipos y jugadores.** Acepta el id (`2021`) o el código (`PL`). |
| `GET` | `/team` | `teams.view` | Equipos guardados. Filtros: `search`, `competition`, `per_page`. |
| `GET` | `/team/{team_id}` | `teams.view` | Detalle de un equipo con su plantel. `404` si no está guardado. |
| `GET` | `/players` | `players.view` | Jugadores guardados (nombre, posición y número de camiseta). Filtros: `search`, `team`, `position`, `per_page`. |

### Administración

| Método | Ruta | Permiso |
|---|---|---|
| `GET` | `/users` (`search`, `role`, `status`, `per_page`) | `users.view` |
| `GET` | `/users/{id}` | `users.view` |
| `POST` | `/users` | `users.create` |
| `PUT` | `/users/{id}` | `users.update` |
| `PATCH` | `/users/{id}/deactivate` y `/users/{id}/activate` | `users.change-status` |
| `GET` | `/roles`, `/roles/{id}` | `roles.view` |
| `POST` | `/roles` | `roles.create` |
| `PUT` | `/roles/{id}` | `roles.update` |
| `DELETE` | `/roles/{id}` | `roles.delete` |
| `GET` | `/permissions` (catálogo con etiquetas) | `roles.view` |

### Formato de error (siempre el mismo)

```json
{
  "error": {
    "status": 404,
    "code": "resource_not_found",
    "message": "Team with id \"999\" was not found.",
    "details": { "resource": "team", "id": 999 }
  }
}
```

| HTTP | `code` | Cuándo |
|---|---|---|
| 401 | `unauthenticated`, `invalid_credentials` | Sin token, token vencido o revocado, credenciales incorrectas. |
| 403 | `forbidden`, `account_inactive` | Falta el permiso o la cuenta está desactivada. |
| 404 | `not_found`, `resource_not_found` | La ruta, el equipo, la liga o el usuario no existe. |
| 409 | `last_administrator`, `role_in_use` | El cambio dejaría el sistema sin administrador, o el rol está en uso. |
| 422 | `validation_failed` (con los errores por campo en `details`), `cannot_deactivate_self`, `role_protected`, `competition_not_available` | Datos inválidos o una regla de negocio. |
| 429 | `too_many_requests`, `external_rate_limit_exceeded` (+ `Retry-After`) | Demasiados intentos de login, o se acabó la cuota de football-data. |
| 503 | `external_service_unavailable` | football-data no responde y no hay copia guardada. |
| 500 | `server_error` | Error inesperado. Nunca expone detalles internos fuera de modo debug. |

Los `code` son estables y la SPA los traduce a mensajes en español.

---

## 6. Usuarios, roles y permisos

- **Catálogo de permisos:**
  - Los permisos están definidos en código, en el enum `PermissionName`, con la forma `subject.action` (por ejemplo `users.create` o `competitions.import`).
  - Un seeder idempotente los sincroniza con las tablas de `spatie/laravel-permission`.
  - Los roles combinan permisos. Los usuarios nunca crean permisos nuevos.
- **Control en el servidor:** cada ruta declara su permiso (`permission:users.create`). La SPA solo oculta lo que no corresponde, y el control real lo hace la API.
- **Formato para CASL:** el API entrega `abilities: [{ "action": "create", "subject": "users" }, ...]`, que la SPA pasa directo a `createMongoAbility()`.
- **Roles del sistema:**
  - `admin` tiene todos los permisos.
  - `viewer` tiene `competitions.view`, `teams.view` y `players.view`.
  - Ninguno de los dos se puede editar ni borrar.
- **Desactivar a un usuario:** pierde el acceso **al instante**, porque se revocan todos sus tokens, y no puede volver a iniciar sesión. Sus datos se conservan y se puede reactivar.
- **Reglas que evitan quedarse sin acceso:**
  - Nadie puede desactivarse a sí mismo.
  - Siempre debe quedar al menos un administrador activo.
  - Un rol asignado a usuarios no se puede borrar.

---

## 7. Frontend

Lo encuentras en `frontend/`, hecho en Vue 3 con Composition API y TypeScript.

- **Estructura modular, igual que el backend:**
  - `shared/` tiene el cliente HTTP, el ACL, los layouts y los componentes reutilizables.
  - `modules/{auth, access, football, dashboard}` contiene, en cada módulo, su API, sus vistas, sus componentes y sus rutas.
- **Sesión (F2):**
  - El token se guarda en `localStorage` junto con su vencimiento.
  - Un interceptor de axios agrega el `Bearer` a cada petición.
  - Ante un `401` de una petición autenticada, la sesión se limpia y la persona vuelve al login con el aviso «Tu sesión expiró».
- **Permisos (F4):**
  - Las reglas CASL que entrega la API alimentan el menú, los botones y los guards del router (`meta.can`).
  - Si alguien entra por URL a una sección sin permiso, ve «No tienes acceso a esta sección», no una pantalla rota.
- **Experiencia (F5):**
  - Estados de carga y listas vacías con indicaciones.
  - Errores claros, y una cuenta regresiva cuando se acaba la cuota de football-data.
  - Un aviso cuando se muestran datos guardados.
  - Toasts de confirmación.
  - Búsqueda, filtros y paginación.
- **Diseño:**
  - Visualmente se basa en una plantilla de administración (Metronic), pero está hecho con **Bootstrap 5 y estilos propios** a partir de sus tokens (colores, tipografía Inter, radios).
  - No se incluye ningún archivo de la plantilla, que es comercial.
  - Es responsive: en móvil el menú lateral se abre con el botón de hamburguesa.
- **Componentes reutilizables:** `PageHeader`, `AppPagination`, `EmptyState`, `LoadingState`, `RequestError`, `ConfirmDialog`, `ToastContainer`, `UserAvatar`, `CrestImage`, `PlayersTable` y `PermissionChecklist`.

---

## 8. Pruebas

```bash
docker compose exec app php artisan test
```

Son **77 pruebas y 367 aserciones**, y corren sobre SQLite en memoria. Hay una protección en `tests/TestCase.php`: si por error apuntaran a la base de desarrollo, abortan antes de tocar nada.

- **Unitarias:**
  - Los casos de uso con sus dependencias simuladas a través de las interfaces (login, roles).
  - El mapper de football-data.
  - La política de frescura de los datos.
  - El catálogo de permisos y su formato CASL.
  - El renderizador de errores.
- **Integración (API + base de datos):**
  - Login, logout y token revocado.
  - Permisos por rol (admin frente a viewer).
  - CRUD de usuarios y roles, y las reglas de negocio.
  - Los cinco endpoints de fútbol.
  - Que una reimportación no duplique datos.
  - Los 404 y 422.
- **Límite de peticiones:**
  - Corte propio con 429 y `Retry-After`.
  - Bloqueo según los headers del proveedor.
  - Respuesta ante un 429 del proveedor.
  - Que los datos guardados sigan funcionando sin cupo.
  - Recuperación tras un minuto.
  - Que la cola deje cupo a los usuarios.

football-data se simula con `Http::fake`, así que las pruebas no gastan cuota real.

### Integración continua (GitHub Actions)

El archivo es `.github/workflows/ci.yml`. Corre en cada push a `main` y en cada pull request, y si llega un push nuevo cancela la ejecución anterior.

| Job | Qué valida |
|---|---|
| **Backend** | PHP 8.5: `composer install`, estilo con **Pint** (`pint --test`) y las **77 pruebas** sobre SQLite en memoria. |
| **Frontend** | Node 22: `npm ci`, **oxlint + ESLint + Prettier** en modo solo lectura (`npm run check`), **type-check** con `vue-tsc` y **build** de producción. |
| **Docker** | Que `compose.yml` sea válido y que las imágenes de `app` y `frontend` se construyan. |

Para correr lo mismo en local:

```bash
docker compose exec app vendor/bin/pint --test && docker compose exec app php artisan test
docker compose exec frontend npm run check && docker compose exec frontend npm run build
```

---

## 9. Decisiones de arquitectura

### Qué se comparó

| Opción | A favor | En contra para este proyecto |
|---|---|---|
| **Capas de Laravel** (controllers, models y services en `app/`) | Rápido, todos lo conocen. | Con tres áreas distintas (auth, ACL e integración externa), `app/` se convierte en un cajón de sastre. La integración con football-data queda mezclada con Eloquent y es difícil de probar aislada. |
| **Arquitectura hexagonal estricta** | Dominio totalmente aislado y puertos claros. | Exige entidades de dominio puras y mappers en ambos sentidos con Eloquent: mucho código repetido para un CRUD con una integración. El enunciado penaliza el sobrediseño. |
| **Clean Architecture estricta** | Reglas de dependencia muy claras. | El mismo costo que la hexagonal, más una capa de presentadores que Laravel ya resuelve con API Resources. |
| **Monolito modular con Clean Architecture pragmática** ✅ | Cada módulo es autónomo. Los casos de uso dependen de interfaces, así que se prueban con mocks. La integración externa queda aislada en un adaptador (`FootballDataClient`). | Los repositorios devuelven modelos Eloquent en lugar de entidades puras: una dependencia consciente del framework. |

### Qué se eligió y por qué

Un **monolito modular** con las capas de Clean Architecture y **puertos y adaptadores donde aportan valor**:

- **Puertos e implementaciones:**
  - `FootballDataProviderInterface` lo implementa `FootballDataClient`.
  - `*RepositoryInterface` lo implementan los repositorios en Eloquent.
  - `TokenIssuerInterface` y `UserSessionTerminatorInterface` los implementa `PassportTokenIssuer`.
- **Inversión de dependencias entre módulos:** `Access` necesita cerrar sesiones al desactivar a alguien, pero no conoce Passport. Define `UserSessionTerminatorInterface` y el módulo `Auth` la implementa, así no hay dependencia circular.
- **Excepciones sin HTTP:** el dominio lanza excepciones que no saben nada de HTTP, como `ResourceNotFoundException` o `ExternalRateLimitExceededException`. Un único `ApiExceptionRenderer` las traduce al formato de error.
- **Por qué devolver modelos Eloquent:** mantener entidades puras duplicaría cada modelo sin una ganancia real en este tamaño. Lo que sí importa aislar, el proveedor externo y la autenticación, queda detrás de interfaces.
- **Eventos para lo secundario:** las tareas secundarias, como completar los dorsales, cuelgan de un evento de dominio (`CompetitionImported`) y no del caso de uso. Así el caso de uso sigue haciendo una sola cosa.

---

## 10. Supuestos

1. **Rutas sin `/api`.** El enunciado pide «respetar las rutas tal como están escritas», así que se publican como `/competitions`, `/team` y `/players`. El backend vive en su propio puerto y no choca con la SPA.
2. **Importar exige un permiso propio.** `GET /competitions/{id}` guarda datos, así que requiere `competitions.import`. El rol de consulta ve la lista de ligas y todo lo ya importado (equipos y jugadores), pero no dispara importaciones.
3. **`{competition_id}`** acepta el id numérico o el código de la liga, igual que football-data.
4. **«Detalle de todas las ligas»** se interpreta como la lista de competiciones del plan, con área, temporada y emblema. El plan gratuito ofrece 13: PL, ELC, BL1, SA, PD, FL1, DED, PPL, CL, EC, WC, BSA y CLI.
5. **Dorsal.** El plan gratuito no lo trae en los planteles. Se obtiene en segundo plano desde `/persons/{id}` y mientras tanto aparece vacío. Algunos jugadores no tienen dorsal asignado en football-data y quedan sin él.
6. **Vigencia de 24 h** para la copia local. Es configurable.
7. **Tokens** de 8 h sin refresh token: al vencer, la SPA pide volver a iniciar sesión.
8. **Idiomas:** la interfaz está en español. Los `message` técnicos de la API están en inglés, porque la SPA muestra su propio texto según el `code`. Las validaciones de los campos sí van en español, porque se muestran tal cual.

---

## 11. Pendientes y mejoras

- **Más análisis en CI:** agregaría análisis estático con Larastan y un reporte de cobertura al pipeline.
- **Pruebas del frontend:** no hay pruebas unitarias con Vitest ni de aceptación con Playwright para los flujos de login, importar y gestionar usuarios (opcional O9).
- **Actualización programada:** podría haber un cron (`schedule:run`) que refresque las ligas importadas en horas de poco uso, aprovechando el cupo libre.
- **Rendimiento en Windows:** con Docker Desktop, el bind mount del código hace que cada petición tarde entre 0,7 y 1,5 s. En Linux, o con el código dentro del contenedor, baja a milisegundos. Para producción se construiría una imagen con el código copiado y la caché de configuración y rutas.
- **Producción:**
  - Servir la SPA compilada desde Nginx.
  - Usar HTTPS.
  - Pasar la caché y la cola a Redis.
  - Considerar refresh tokens.

---

## 12. Opcionales realizados

| ID | Opcional | Dónde |
|---|---|---|
| O1, O2 | DDD liviano: módulos como contextos acotados. Puertos y adaptadores donde aportan valor | `backend/app/Modules`, [sección 9](#9-decisiones-de-arquitectura) |
| O4 | Eventos: `CompetitionImported` y su listener | `Football/Domain/Events`, `Football/Infrastructure/Listeners` |
| O5 | Decisión de arquitectura argumentada | [sección 9](#9-decisiones-de-arquitectura) |
| O6 | SOLID y Clean Code: clases pequeñas, inyección por interfaces, sin lógica en los controllers | Todo el backend |
| O7, O8 | Pruebas unitarias y de integración (77) | `backend/tests` |
| O11 | CI con GitHub Actions: estilo, pruebas, lint, tipos, build y Docker | `.github/workflows/ci.yml` |
| O13 | Pinia | `frontend/src/modules/auth/stores`, `shared/stores` |
| O14 | Composition API + TypeScript | Todo el frontend |
| O15 | Componentes reutilizables | `frontend/src/shared/components`, `modules/*/components` |
| O16 | ACL con CASL en rutas, menú y botones | `frontend/src/shared/acl`, `router/guards.ts` |
| O17 | Docker Compose con Nginx + PHP-FPM sobre Linux | `compose.yml`, `docker/` |
| O18 | Cola con Job, Listener y Event que respetan el límite | `SyncPlayerDetailsJob`, contenedor `queue` |
| O19 | Modelo de datos y diagrama de secuencia | `docs/modelo-datos.*`, `docs/flujo-importacion.*` |
