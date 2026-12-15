[🇫🇷 Version française](README.fr.md) | 🇬🇧 English version

---

# 🏔️ Summit Stats

> *GPX analytics pipeline for hiking and trail running: parsing, elevation enrichment, slope-based segmentation and per-activity metric aggregation, with a progression dashboard. Laravel and Vue.js, built with strict TDD and deployed through CI/CD.*

![Status](https://img.shields.io/badge/Status-V4%20In%20Progress-blue)
[![CI](https://github.com/MarvinLeRouge/Summit-Stats/actions/workflows/ci.yml/badge.svg)](https://github.com/MarvinLeRouge/Summit-Stats/actions/workflows/ci.yml)
[![E2E](https://github.com/MarvinLeRouge/Summit-Stats/actions/workflows/e2e.yml/badge.svg)](https://github.com/MarvinLeRouge/Summit-Stats/actions/workflows/e2e.yml)
[![CD](https://github.com/MarvinLeRouge/Summit-Stats/actions/workflows/build-push-deploy.yml/badge.svg)](https://github.com/MarvinLeRouge/Summit-Stats/actions/workflows/build-push-deploy.yml)
![PHP](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Vue.js](https://img.shields.io/badge/Vue.js-3-4FC08D?logo=vuedotjs&logoColor=white)

[![codecov backend](https://img.shields.io/codecov/c/github/MarvinLeRouge/Summit-Stats?flag=backend&label=backend&logo=codecov)](https://codecov.io/gh/MarvinLeRouge/Summit-Stats)
[![codecov frontend](https://img.shields.io/codecov/c/github/MarvinLeRouge/Summit-Stats?flag=frontend&label=frontend&logo=codecov)](https://codecov.io/gh/MarvinLeRouge/Summit-Stats)
[![License](https://img.shields.io/github/license/MarvinLeRouge/Summit-Stats?cacheSeconds=3600)](LICENSE)

---

## Versions

**V4 (in progress)** - Security hardening, read-only sharing with email invite, portfolio deployment on a public subdomain, full design overhaul with dark mode. See roadmap below.

**V3 (current, [v3.0.0](https://github.com/MarvinLeRouge/Summit-Stats/releases/tag/v3.0.0))** - Docker Compose stack (PostgreSQL, Redis), Playwright E2E suite, production deployment behind Traefik with automated CI/CD.

**V2 ([v2.0.0](https://github.com/MarvinLeRouge/Summit-Stats/releases/tag/v2.0.0))** - Geographic visualization: zoomable elevation profile with map synchronization, interactive OSM map with GPX trace, automatic altitude enrichment via OpenTopoData, SSE upload progress.

**V1 ([v1.0.0](https://github.com/MarvinLeRouge/Summit-Stats/releases/tag/v1.0.0))** - Full pipeline: GPX parsing, slope segmentation, 22 metrics per activity, REST API, Vue.js 3 dashboard, GitHub Actions CI.

---

## Concept

Summit Stats segments each GPX trace by terrain type and slope class, then lets you compose your own progression metrics through a dynamic filtering interface. Each activity stores 22 aggregated metrics, computed by a GPX pipeline of 6 services built with strict TDD. See [docs/product-context.md](docs/product-context.md) for the full rationale.

---

## Features

- **GPX import**: drag & drop upload, automatic analysis on import
- **GPX analysis pipeline**: segmentation by type (ascent / descent / flat) and slope class, Haversine formula, elevation smoothing via sliding average window
- **22 stats per activity**: total and moving speed (pauses > 30s excluded), ascent speed (average / to summit / longest non-descending segment), descent rate, % breakdown by slope class for both ascent and descent
- **On-demand recalculation**: per-activity button + `php artisan stats:recalculate` command
- **Progression dashboard**: time-series charts recalculated on the fly by metric, type, environment, period and slope range
- **Advanced filters**, combinable: activity type, environment, period, specific activity, slope range (from / to)
- **Activity history**: paginated list with filters and summary stats

---

## Architecture

```
app/
├── Http/
│   ├── Controllers/Api/     # Thin controllers, delegate all logic to services
│   ├── Requests/            # Form Requests (input validation)
│   └── Traits/              # ApiResponse: standardised JSON responses
├── Models/                  # Activity, Segment
└── Services/
    ├── ActivityService.php              # Persistence: store, update, recalculate, destroy
    └── Gpx/                             # GPX analysis pipeline (strict TDD)
        ├── GpxParserService             # XML parsing → normalised point array
        ├── ElevationEnrichmentService   # Optional altitude enrichment via OpenTopoData
        ├── ElevationCalculatorService   # Haversine distance, D+/D-, total & moving duration
        ├── SegmentationService          # Segmentation by terrain type and slope class
        ├── StatsAggregatorService       # Aggregation of 22 metrics
        └── GpxAnalysisOrchestrator      # Full pipeline orchestration

resources/js/
├── pages/         # Dashboard, Activities, ActivityDetail, Login
├── components/    # NavBar, GpxUploadForm, StatCard, PctBar, ProgressionChart
├── helpers/       # Formatting (distance, duration, speed, date)
├── stores/        # Pinia store (activities)
└── router/        # Vue Router with authentication guard
```

---

## Testing

### Backend: Pest

```bash
php artisan test                        # run all tests
php artisan test --coverage             # with coverage report (requires pcov)
php artisan test --coverage --min=85    # with minimum threshold
```

- **Strict TDD** on all 6 GPX services: tests written before implementation
- **Feature tests** on every API endpoint + Artisan command
- **Unit tests** on models and the `ApiResponse` trait
- **Regression test** on a real GPX trace (11.8 km, ~470 m elevation gain)
- In-memory SQLite (`:memory:`) for full test isolation

### Frontend: Vitest

```bash
npm run test:coverage    # run unit tests with coverage report
```

- Unit tests on components, helpers and the Pinia store
- JSDOM environment, Vue Test Utils

### E2E: Playwright

```bash
npm run test:e2e    # requires the Docker stack to be running (see Docker section)
```

- Spec files covering auth, upload, dashboard, activity list and detail
- Runs against the full Docker stack (Nginx + PHP-FPM + PostgreSQL)
- Chromium only

---

## CI/CD

### Pre-commit hooks

Husky + lint-staged run automatically on every `git commit`:

- **JS/Vue** staged files: `eslint --fix` then `prettier --write`
- **PHP** staged files: `vendor/bin/pint`

Style issues are auto-fixed before the commit is recorded, so they never reach CI.

### CI workflow

[`CI`](.github/workflows/ci.yml) triggers on pull requests to `main` and `v2`, on pushes to those branches (except docs-only changes: `docs/**` and `*.md`), and on `workflow_dispatch` (used by the changelog bot PR).

A `changes` job ([`dorny/paths-filter`](https://github.com/dorny/paths-filter)) detects whether the backend (`app/`, `config/`, `database/`, `routes/`, `tests/`, Composer files...) or the frontend (`resources/`, npm and Vite files) changed. Only the jobs of the changed side run, all in parallel:

| Job | Runs when | Content |
|---|---|---|
| `Backend: lint` | backend changed | Pint (`--test`) and PHPStan |
| `Backend: test` | backend changed | Pest with pcov coverage (`--min=85`), report uploaded to Codecov (`backend` flag) |
| `Backend: security` | backend changed | `composer audit` |
| `Frontend: lint` | frontend changed | ESLint |
| `Frontend: test` | frontend changed | Vitest with coverage, report uploaded to Codecov (`frontend` flag) |
| `Frontend: security` | frontend changed | `npm audit --audit-level=critical` |
| `CI status` | always | Aggregator, the required status check of the `main` ruleset: fails if any job above failed or was cancelled (skipped jobs count as passed) |

Coverage thresholds (`codecov.yml`, blocking): project 85% (±2%), patch 90% (±5%).

### E2E workflow

[`E2E`](.github/workflows/e2e.yml) triggers on push to `main`:

- Builds and starts the full Docker stack
- Runs migrations and seeds test data (user + sample activity)
- Runs the Playwright suite (Chromium)
- Uploads Playwright HTML report as artifact on failure (7-day retention)
- **Gates production deployment**: the CD workflow only triggers if E2E passes

### CD workflow

[`build-push-deploy`](.github/workflows/build-push-deploy.yml) is triggered by E2E success via `workflow_run`:

- Builds and pushes two Docker images to GHCR: `app` (PHP-FPM) and `nginx` (assets baked in)
- Images tagged with short SHA (`sha-xxxxxxx`) and `latest`
- Deploys to the production server via SSH: pulls new images, `docker compose up -d`, applies pending migrations
- `workflow_dispatch` available for manual redeploys (hotfixes, rollbacks), bypassing the E2E gate

```
push main
    ├── CI ─────────── changes → lint / test / security (parallel) → CI status
    └── E2E ─────────── Playwright (full Docker stack)
              │ workflow_run (success only)
              ▼
      build-push-deploy ── build → GHCR → SSH deploy

workflow_dispatch ──────► build-push-deploy  (manual, bypasses E2E)
```

---

## Production

The application runs on a VPS behind a shared Traefik reverse proxy, with images built in CI and stored in GHCR: no source code or build step on the server. See [docs/operations.md](docs/operations.md) for the full stack, the CI/CD pipeline, and the deployment procedure.

---

## API endpoints

REST routes under `/api`, all protected by Sanctum (session cookie for the web app, Bearer token for scripts) except `/api/login` and the Sentry error relay. Full reference, including the `/api/stats` filtering example, in [docs/api/api_endpoints.md](docs/api/api_endpoints.md).

---

## Installation

**Prerequisites**: PHP >= 8.3 (`pdo_pgsql`, `pdo_sqlite` for tests, `xml`, `mbstring`, `fileinfo`, `pcov`), Composer >= 2, Node.js >= 18, Docker (for PostgreSQL)

```bash
git clone https://github.com/MarvinLeRouge/Summit-Stats.git && cd Summit-Stats
composer install && npm install
cp .env.example .env
# Fill in APP_USER_NAME, APP_USER_EMAIL, APP_USER_PASSWORD, DB_PASSWORD
php artisan key:generate
# ⚠️ Manually create .env.testing with DB_DATABASE=:memory: (not committed)
docker compose up -d postgres            # PostgreSQL 16 on 127.0.0.1:5433
php artisan migrate
php artisan db:seed --class=UserSeeder   # creates the user defined in .env
php artisan serve                         # → http://localhost:8000
npm run dev                               # → http://localhost:5173 (HMR)
```
---

## Docker

A full development stack is provided via Docker Compose:

| Service | Description | Host port |
|---|---|---|
| `nginx` | Web server | via Traefik |
| `app` | PHP-FPM (Laravel) | not exposed |
| `postgres` | PostgreSQL 16 | `127.0.0.1:5433` |
| `redis` | Redis 7 | `127.0.0.1:6379` |
| `queue` | Laravel queue worker | not exposed |
| `vite` | Vite dev server (HMR), on demand: `docker compose --profile vite up -d vite` | `127.0.0.1:5174` |

**Prerequisites:** a local Traefik instance must be running and attached to the `traefik-public` Docker network. Add the following entry to `/etc/hosts`:

```
127.0.0.1 summit-stats.marvinlerouge.local
```

```bash
cp .env.example .env
# Fill in APP_USER_NAME, APP_USER_EMAIL, APP_USER_PASSWORD and DB_PASSWORD
docker compose up -d --build
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed --class=UserSeeder   # creates the user defined in .env
docker compose run --rm vite sh -c "npm ci --prefer-offline && npm run build"   # compiled assets in public/build
```

The app is then available at `http://summit-stats.marvinlerouge.local`. It serves the compiled assets: rerun the build line above after a frontend change. `vite` does not start with the stack: while it runs, Laravel loads the assets from it and the strict CSP (`script-src 'self'`) blocks them, so the page stays blank.

> Note: PostgreSQL is used in Docker. SQLite (`:memory:`) is used only for unit/feature tests.

---

## About

Personal project with a dual purpose:

- **Learning**: layered service architecture (TDD, single responsibility, dependency injection), geospatial algorithms (Haversine, sliding average smoothing, GPS trace segmentation), and modern tooling (Laravel 13, Vue.js 3 Composition API, Pinia, Chart.js, Pest, GitHub Actions)
- **Portfolio**: demonstrates a structured, tested and documented approach, from scoping to CI

---

## 🗂️ Slope classes

| Class | Label | Range |
|---|---|---|
| `lt5`   | Flat     |  < 5 %      |
| `5_15`  | Moderate | 5 % to 15 %  |
| `15_25` | Steep    | 15 % to 25 % |
| `25_35` | Hard     | 25 % to 35 % |
| `gt35`  | Extreme  | > 35 %      |

---

## 🛠️ Tech stack

| Layer | Technology |
|---|---|
| Backend | ![Laravel](https://img.shields.io/badge/Laravel_13-FF2D20?logo=laravel&logoColor=white&style=flat-square) ![PHP](https://img.shields.io/badge/PHP_8.5-777BB4?logo=php&logoColor=white&style=flat-square) |
| Database | ![PostgreSQL](https://img.shields.io/badge/PostgreSQL_16-336791?logo=postgresql&logoColor=white&style=flat-square) ![SQLite](https://img.shields.io/badge/SQLite_%3Amemory%3A_(tests)-003B57?logo=sqlite&logoColor=white&style=flat-square) |
| Auth | Laravel Sanctum (email and password login) |
| Frontend | ![Vue.js](https://img.shields.io/badge/Vue.js_3-4FC08D?logo=vuedotjs&logoColor=white&style=flat-square) ![Vite](https://img.shields.io/badge/Vite-646CFF?logo=vite&logoColor=white&style=flat-square) |
| Charts | ![Chart.js](https://img.shields.io/badge/Chart.js-FF6384?logo=chartdotjs&logoColor=white&style=flat-square) |
| Map | ![Leaflet](https://img.shields.io/badge/Leaflet-199900?logo=leaflet&logoColor=white&style=flat-square) |
| State | ![Pinia](https://img.shields.io/badge/Pinia-FFD859?logo=pinia&logoColor=black&style=flat-square) |
| Backend testing | ![Pest](https://img.shields.io/badge/Pest-8A2BE2?style=flat-square), strict TDD on the GPX pipeline |
| Frontend testing | ![Vitest](https://img.shields.io/badge/Vitest-6E9F18?logo=vitest&logoColor=white&style=flat-square) + Vue Test Utils |
| E2E testing | ![Playwright](https://img.shields.io/badge/Playwright-2EAD33?logo=playwright&logoColor=white&style=flat-square) (Chromium) |
| PHP linting | ![Pint](https://img.shields.io/badge/Laravel_Pint-FF2D20?logo=laravel&logoColor=white&style=flat-square) (PSR-12) |
| JS linting | ![ESLint](https://img.shields.io/badge/ESLint-4B32C3?logo=eslint&logoColor=white&style=flat-square) ![Prettier](https://img.shields.io/badge/Prettier-F7B93E?logo=prettier&logoColor=black&style=flat-square) |
| Infrastructure | ![Docker](https://img.shields.io/badge/Docker-2496ED?logo=docker&logoColor=white&style=flat-square) ![Nginx](https://img.shields.io/badge/Nginx-009639?logo=nginx&logoColor=white&style=flat-square) PHP-FPM |
| Production | ![Traefik](https://img.shields.io/badge/Traefik-24A1C1?logo=traefikproxy&logoColor=white&style=flat-square) reverse proxy + Let's Encrypt TLS |
| Pre-commit | ![Husky](https://img.shields.io/badge/Husky-000000?style=flat-square&logo=git&logoColor=white) + lint-staged (auto-fix on staged files) |
| CI | ![GitHub Actions](https://img.shields.io/badge/GitHub_Actions-2088FF?logo=githubactions&logoColor=white&style=flat-square) ![Codecov](https://img.shields.io/badge/Codecov-F01F7A?logo=codecov&logoColor=white&style=flat-square) |
| CD | ![GHCR](https://img.shields.io/badge/GHCR-181717?logo=github&logoColor=white&style=flat-square) GitHub Container Registry |

---

## 🔐 Multi-user considerations

Summit Stats is currently a single-user private tool by design (see [SECURITY.md](SECURITY.md)). A security audit (OWASP Top 10:2025 + ASVS 5.0) identified three points that are acceptable under this single-user model but **must** be addressed before Phase 2 of the roadmap (read-only sharing) introduces a second identity:

- **Sanctum token storage**: resolved by FEAT-006. The web app authenticates with the Sanctum SPA session: an HttpOnly cookie scripts cannot read, CSRF-checked (`statefulApi()` in `bootstrap/app.php`). No token is stored in the browser any more; `localStorage` only keeps a non-secret "logged in" hint for the router.
- **Object-level authorization (IDOR)**: resolved by FEAT-004 and FEAT-005. Login identifies the user by email, every activity has an owner (`activities.user_id`), `{activity}` only resolves to the logged-in user's activities (someone else's id answers 404, see `routes/api.php`), and the list and stats only cover the user's own activities.
- **Token lifetime**: resolved by FEAT-006. The web session expires after `SESSION_LIFETIME` minutes of inactivity (120 by default) and its id is rotated at login. Bearer tokens remain for scripts only (created by `UserSeeder`, `SANCTUM_TOKEN_EXPIRATION`, 30 days).

**Read-only viewers (Phase 2a, FEAT-007 to FEAT-009).** Besides the owner, the app now has `viewer` accounts, created and revoked from the command line (`php artisan viewer:create`, `viewer:revoke`, no registration endpoint). The owner shares each activity with chosen viewers from its detail page ("Shared with"). A viewer sees only the activities shared with them (list, detail, map, stats), any other id answers 404, and every write route (import, update, delete, recalculate, sharing) answers 403, enforced by `ActivityPolicy`. Viewers never see each other or the share lists. The role kept in the browser only hides buttons; the API stays the authority. See [ADR 0011](docs/adr/0011-per-viewer-activity-sharing.md).

---

## 🗺️ Roadmap

V1, V2 and V3 are delivered; V4 (security hardening, read-only sharing, portfolio deployment, design overhaul) is in progress. Full detail in [docs/roadmap.md](docs/roadmap.md).

---

## 📚 Documentation

- [docs/architecture.md](docs/architecture.md): repository layout, backend layers, frontend structure
- [docs/product-context.md](docs/product-context.md): why this project exists
- [docs/operations.md](docs/operations.md): production stack, CI/CD pipeline, deployment
- [docs/design-system.md](docs/design-system.md): Tailwind, Chart.js and Leaflet conventions
- [docs/api/api_endpoints.md](docs/api/api_endpoints.md): full API reference
- [docs/guides/backend_developer_guide.md](docs/guides/backend_developer_guide.md): day-to-day backend conventions
- [docs/guides/frontend_developer_guide.md](docs/guides/frontend_developer_guide.md): day-to-day frontend conventions
- [docs/guides/user_guide.md](docs/guides/user_guide.md): using Summit Stats: import, stats, progression
- [docs/adr/](docs/adr/): architecture decision records
- [CONTRIBUTING.md](CONTRIBUTING.md), [SECURITY.md](SECURITY.md), [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md)

---

## 📋 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.
