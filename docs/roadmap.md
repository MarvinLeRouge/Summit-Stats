[🇫🇷 Version française](roadmap.fr.md) | 🇬🇧 English version

---

# Roadmap

### ✅ V1 - Delivered

- [x] Project scoping and architecture
- [x] **P1**: Setup (Laravel 12, Pest, Sanctum, Vue.js 3)
- [x] **P2**: Data model / Modèle de données (migrations, Eloquent)
- [x] **P3**: GPX algorithm (parsing, segmentation, stats), *strict TDD*
- [x] **P4**: REST API (7 endpoints + feature tests)
- [x] **P5**: Vue.js frontend (dashboard, charts, dynamic filters)
- [x] **P6**: Quality (99% coverage, PHPDoc, Pint, ESLint)
- [x] **P7**: DevOps (GitHub Actions CI, documentation)

### ✅ V2 - Delivered

- [x] **P1**: Track points storage + `/api/activities/{id}/track` endpoint
- [x] **P2**: Elevation profile (Chart.js + zoom)
- [x] **P3**: OSM map with GPX trace (Leaflet)
- [x] **P4**: Quality (tests, coverage, linting)
- [x] **P5**: DevOps (CI update, V2 documentation)

### ✅ V3 - Delivered

- [x] E2E test suite (Playwright, 32 scenarios, dedicated CI workflow)
- [x] Docker Compose stack (Nginx, PHP-FPM, PostgreSQL, Redis, queue worker)
- [x] Frontend coverage reporting on Codecov (per-flag badges)
- [x] Production deployment: Traefik, HTTPS, GHCR, SSH CD pipeline
- [x] Pre-commit hooks: Husky + lint-staged (auto-fix PHP and JS/Vue)
- [x] Optimised CI/CD pipeline: lint-first, E2E-gated deploy, workflow chaining

### 🔜 V4 - In progress

Full plan: `docs/work-in-progress/v4-action-plan.md` (local file, not tracked in git).

**Phase 1 - Security hardening (target v3.1.0)**
- [x] Password authentication - password-based login form (Sanctum via credentials)
- [x] Rate limiting on login, Sanctum token expiration policy
- [x] Explicit CORS configuration and security headers (CSP, HSTS, X-Frame-Options, ...)
- [x] Automated database backup - weekly `pg_dump` and GPX archive on the VPS, stored and mailed only when something changed, rotation, restore documentation (CHORE-006)
- [x] OWASP Top 10:2025 + ASVS audit pass
- [x] Static analysis (PHPStan/Larastan) in the pre-commit hook and CI
- [x] CI pipeline audit and optimization

**Phase 2 - Read-only sharing (target v4.0.0)**
- Phase 2a - Read-only viewer accounts with per-activity visibility control
  - [x] FEAT-007 - Viewer role: `users.role` (owner or viewer, existing users become owners), ActivityPolicy blocking every write route for viewers, `viewer:create` and `viewer:revoke` commands, role returned at login
  - [x] FEAT-008 - Per-viewer activity sharing: `activity_viewer` pivot, shared activities visible to their viewers (list, detail, track, stats), owner API to list viewers and set an activity's shares
  - [x] FEAT-009 - Viewer UI: read-only banner and no write controls for viewers, "Shared with" checkboxes on the activity page for the owner, docs
- [ ] Email invite and activation flow (Brevo)
- [ ] Public read-only demo account

**Phase 3 - Portfolio deployment (target v4.1.0)**
- [ ] Dedicated public portfolio subdomain (demo and viewer accounts) behind Traefik, distinct from the current private production instance, dev/prod parity re-verified
- [ ] Activity export - CSV or JSON download from the interface

**Phase 4 - Design overhaul (target v4.2.0)**
- [ ] Full visual identity refresh
- [ ] Dark mode
- [ ] Accessibility pass

## Section 5 - Maintenance

- [x] FIX-001 - Patch dependency advisories blocking the CI security gates (shell-quote, vite, undici, follow-redirects, vitest, symfony, laravel)
- [x] CI-001 - Run CI on the changelog bot PR so its auto-merge can complete
- [x] TEST-001 - Close per-file coverage gaps: remove the one-shot `MigrateFromSqlite` command (data already migrated)
- [x] DOCS-001 - Describe PostgreSQL as the development database (README, CONTRIBUTING, architecture, ADR 0004 update)
- [x] FIX-002 - Pin the pecl redis extension and cache the E2E Docker build (transient pecl.php.net outage broke the merge E2E)
- [x] FIX-003 - Set DB_PORT=5433 in .env.example to match the host port of the dev postgres container
- [x] FIX-004 - Run npm ci in the vite dev container so it stops rewriting package-lock.json
- [x] FIX-005 - Keep the health check test working with Laravel 12.73 (partial DB mock), update the Laravel minor and patch group with Symfony held on 7.4
- [x] CHORE-001 - Move to Node 26 LTS: `node:20-alpine` in the Dockerfile and the vite dev service, CI on 22, add `engines` (action majors handled with the cross-project actions task)
- [x] DOCS-002 - Update the README CI section: it describes sequential lint-then-tests, `ci.yml` now runs path-filtered parallel jobs behind the `ci-status` aggregator
- [x] CHORE-002 - Load prod config from shared/env (app.env + secrets.env) instead of compose/.env.prod, single copy of the database password
- [x] CI-002 - Move every GitHub Action to its current major pinned by commit SHA, changelog workflow on Node 26, Dependabot docker and github-actions entries
- [x] CI-003 - Rename the deploy workflow to build-push-deploy.yml, two explicit jobs (Build & push, Deploy), no functional change
- [x] CHORE-003 - Update eslint and @eslint/js to 10
- [x] CHORE-004 - Move to PHP 8.5 (Docker image, CI, composer constraint, docs)
- [x] CHORE-005 - Upgrade to Laravel 13 with Pest 4 and PHPUnit 12 (Symfony held on 7.4)
- [x] CI-004 - Raise the coverage floor from 80% to 85% (gates and docs)
- [x] CI-005 - Scan staged changes for secrets with gitleaks in the pre-commit hook
- [x] CI-006 - Run one deploy at a time (concurrency group), so close merges no longer remove each other's containers
- [x] CHORE-007 - Remove hammerjs, unused since chartjs-plugin-zoom 3 (native pointer events)
- [x] FIX-006 - Resolve the app upstream through Docker DNS in nginx, so recreating the app container no longer leaves nginx on a stale IP (502)
- [x] CHORE-008 - Start the Vite dev server on demand only (compose profile): while it ran, the strict CSP blocked its assets and the local page stayed blank
- [x] FIX-007 - Patch the critical cross-spawn advisory (GHSA-ghv9-86vm-4v8m, command injection on Windows) in the npm lockfile: cross-spawn 7.0.6 -> 7.1.2, lockfile only, the CI audit gate would fail every PR
- [x] FIX-008 - Patch the new composer advisories failing the CI security gate on main (laravel/framework 13.46, symfony 8.2.1, guzzle 8.7, carbon 3.15.2, league/commonmark 2.10.12), lockfile only
- [x] CHORE-009 - Standard pull request template and PR title rule in CONTRIBUTING
- [x] CHORE-010 - Dependabot waits 7 days before proposing a newly published version (`cooldown` on every ecosystem), against malicious or unstable releases pulled in on day one; security updates are not delayed
- [x] FIX-009 - Patch the composer advisories failing the CI security gate on main (symfony components 8.2.2 including the critical psr-http-message-bridge CVE-2026-149647/149648, guzzle 8.8.1, league/commonmark 2.11.1), lockfile only
- [x] DOCS-003 - Align the README introduction with the other portfolio projects (language menu, title, tagline, stack and quality badges, Concept)
- [x] DOCS-004 - Align the README sections with the other portfolio projects (names, order, one pictogram per section) and correct the prerequisites (PHP 8.5, Node.js 26, no .env.testing)
- [x] FIX-010 - Carry forward the coverage of the part that CI did not run (Codecov flags), so its README badge no longer shows "unknown"
- [x] FIX-011 - Patch the composer advisories failing the CI security gate (egulias/email-validator 4.0.7, league/commonmark 2.12.1, nesbot/carbon 3.17.0, nette/utils 4.1.7), lockfile only

## Section 6 - Observability

- [x] FEAT-001 - Emit production logs as JSON (one object per line on stderr), constant log messages with context
- [x] FEAT-002 - Report unhandled Laravel and frontend errors to Sentry, frontend events relayed through the backend
- [x] FEAT-003 - Health check endpoint `/health` verifying the database and Redis

## Section 7 - Multi-user prerequisites

Fixes for the three points of the README "Multi-user considerations", required before Phase 2 adds a second identity.

- [x] FEAT-004 - Log in with email and password instead of the first user's password (API, login page, E2E)
- [x] FEAT-005 - Activity ownership: `user_id` on activities (existing ones assigned to the current user), list, detail, track and stats limited to the owner, 404 for someone else's activity
- [x] FEAT-006 - Sanctum SPA cookie authentication (HttpOnly session cookie, CSRF), replacing the Bearer token kept in localStorage and its 30-day lifetime
