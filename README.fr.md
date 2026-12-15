🇫🇷 Version française | [🇬🇧 English version](README.md)

---

# 🏔️ Summit Stats

> *Pipeline d'analyse de traces GPX pour la randonnée et le trail : parsing, enrichissement altimétrique, segmentation par classe de pente et agrégation de métriques par activité, avec un dashboard de progression. Laravel et Vue.js, développé en TDD strict et déployé en CI/CD.*

![Status](https://img.shields.io/badge/Status-V4%20En%20cours-blue)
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

**V4 (en cours)** - Durcissement sécurité, partage en lecture seule avec invitation par email, déploiement portfolio sur un sous-domaine public, refonte visuelle complète avec dark mode. Voir la roadmap ci-dessous.

**V3 (actuelle, [v3.0.0](https://github.com/MarvinLeRouge/Summit-Stats/releases/tag/v3.0.0))** - Stack Docker Compose (PostgreSQL, Redis), suite de tests E2E Playwright, déploiement en production derrière Traefik avec CI/CD automatisé.

**V2 ([v2.0.0](https://github.com/MarvinLeRouge/Summit-Stats/releases/tag/v2.0.0))** - Visualisation géographique : profil altimétrique zoomable avec synchronisation carte, carte OSM interactive avec tracé GPX, enrichissement automatique des altitudes via OpenTopoData, progression SSE à l'upload.

**V1 ([v1.0.0](https://github.com/MarvinLeRouge/Summit-Stats/releases/tag/v1.0.0))** - Pipeline complet : parsing GPX, segmentation par pente, 22 métriques par activité, API REST, dashboard Vue.js 3, CI GitHub Actions.

---

## Concept

Summit Stats segmente chaque trace GPX par type de terrain et classe de pente, puis vous laisse composer vos propres métriques de progression via une interface de filtrage dynamique. Chaque activité stocke 22 métriques agrégées, calculées par un pipeline GPX de 6 services développés en TDD strict. Voir [docs/product-context.fr.md](docs/product-context.fr.md) pour le détail.

---

## Fonctionnalités

- **Import GPX** : upload avec drag & drop, analyse automatique à l'import
- **Pipeline d'analyse GPX** : segmentation par type (montée / descente / plat) et classe de pente, formule de Haversine, lissage du dénivelé par moyenne glissante
- **22 statistiques par activité** : vitesse totale et en mouvement (pauses > 30s exclues), vitesse ascensionnelle (moyenne / → sommet / long tronçon non descendant), vitesse descensionnelle, répartition % par classe de pente en montée et en descente
- **Recalcul à la demande** : bouton par activité + commande `php artisan stats:recalculate`
- **Dashboard de progression** : graphes temporels recalculés à la volée par métrique, type, milieu, période et plage de pente
- **Filtres avancés**, combinables : type d'activité, milieu, période, activité spécifique, plage de pente (de / à)
- **Historique des sorties** : liste paginée avec filtres et stats résumées

---

## Architecture

```
app/
├── Http/
│   ├── Controllers/Api/     # Controllers minces, délèguent aux services
│   ├── Requests/            # Form Requests (validation)
│   └── Traits/              # ApiResponse : réponses JSON standardisées
├── Models/                  # Activity, Segment
└── Services/
    ├── ActivityService.php              # Persistance : store, update, recalculate, destroy
    └── Gpx/                             # Pipeline d'analyse GPX (TDD strict)
        ├── GpxParserService             # Parsing XML → tableau de points normalisés
        ├── ElevationEnrichmentService   # Enrichissement altimétrique optionnel via OpenTopoData
        ├── ElevationCalculatorService   # Distance (Haversine), D+/D-, durée totale et en mouvement
        ├── SegmentationService          # Découpage par type et classe de pente
        ├── StatsAggregatorService       # Agrégation des 22 métriques
        └── GpxAnalysisOrchestrator      # Orchestration du pipeline complet

resources/js/
├── pages/         # Dashboard, Activities, ActivityDetail, Login
├── components/    # NavBar, GpxUploadForm, StatCard, PctBar, ProgressionChart
├── helpers/       # Formatage (distance, durée, vitesse, date)
├── stores/        # Pinia store (activities)
└── router/        # Vue Router avec garde d'authentification
```

---

## Tests

### Backend : Pest

```bash
php artisan test                        # lancer tous les tests
php artisan test --coverage             # avec rapport de couverture (nécessite pcov)
php artisan test --coverage --min=85    # avec seuil minimum
```

- **TDD strict** sur les 6 services GPX : tests écrits avant le code
- **Feature tests** sur chaque endpoint API + commande Artisan
- **Tests unitaires** sur les modèles et le trait `ApiResponse`
- **Test de régression** sur une vraie trace GPX (11.8 km, ~470 m D+)
- Base de test SQLite en mémoire (`:memory:`) pour une isolation totale des tests

### Frontend : Vitest

```bash
npm run test:coverage    # tests unitaires avec rapport de couverture
```

- Tests unitaires sur les composants, les helpers et le store Pinia
- Environnement JSDOM, Vue Test Utils

### E2E : Playwright

```bash
npm run test:e2e    # nécessite le stack Docker en cours d'exécution (voir section Docker)
```

- Fichiers de spec couvrant l'auth, l'upload, le dashboard, la liste et le détail des activités
- S'exécute sur le stack Docker complet (Nginx + PHP-FPM + PostgreSQL)
- Chromium uniquement

---

## CI/CD

### Hooks pre-commit

Husky + lint-staged s'exécutent automatiquement à chaque `git commit` :

- **Fichiers JS/Vue** stagés : `eslint --fix` puis `prettier --write`
- **Fichiers PHP** stagés : `vendor/bin/pint`

Les problèmes de style sont corrigés avant l'enregistrement du commit, ils n'atteignent donc jamais la CI.

### Workflow CI

[`CI`](.github/workflows/ci.yml) est déclenché sur les pull requests vers `main` et `v2`, sur les push vers ces branches (sauf changements purement documentaires : `docs/**` et `*.md`), et sur `workflow_dispatch` (utilisé par la PR du bot de changelog).

Un job `changes` ([`dorny/paths-filter`](https://github.com/dorny/paths-filter)) détecte si le backend (`app/`, `config/`, `database/`, `routes/`, `tests/`, fichiers Composer...) ou le frontend (`resources/`, fichiers npm et Vite) a changé. Seuls les jobs du côté modifié tournent, tous en parallèle :

| Job | Tourne quand | Contenu |
|---|---|---|
| `Backend: lint` | backend modifié | Pint (`--test`) et PHPStan |
| `Backend: test` | backend modifié | Pest avec couverture pcov (`--min=85`), rapport envoyé à Codecov (flag `backend`) |
| `Backend: security` | backend modifié | `composer audit` |
| `Frontend: lint` | frontend modifié | ESLint |
| `Frontend: test` | frontend modifié | Vitest avec couverture, rapport envoyé à Codecov (flag `frontend`) |
| `Frontend: security` | frontend modifié | `npm audit --audit-level=critical` |
| `CI status` | toujours | Agrégateur, check obligatoire du ruleset de `main` : échoue si un job ci-dessus a échoué ou a été annulé (un job sauté compte comme réussi) |

Seuils de couverture (`codecov.yml`, bloquants) : projet 85 % (±2 %), patch 90 % (±5 %).

### Workflow E2E

[`E2E`](.github/workflows/e2e.yml) est déclenché sur push vers `main` :

- Build et démarrage du stack Docker complet
- Migrations et seed des données de test (utilisateur + activité exemple)
- Exécution de la suite Playwright (Chromium)
- Upload du rapport HTML Playwright en artifact en cas d'échec (rétention 7 jours)
- **Conditionne le déploiement** : le workflow CD ne se déclenche que si l'E2E passe

### Workflow CD

[`build-push-deploy`](.github/workflows/build-push-deploy.yml) est déclenché par le succès de l'E2E via `workflow_run` :

- Build et push de deux images Docker vers GHCR : `app` (PHP-FPM) et `nginx` (assets intégrés)
- Images taguées avec le SHA court (`sha-xxxxxxx`) et `latest`
- Déploiement sur le serveur de production via SSH : pull des nouvelles images, `docker compose up -d`, application des migrations en attente
- `workflow_dispatch` disponible pour les redéploiements manuels (hotfixes, rollbacks), en contournant le gate E2E

```
push main
    ├── CI ─────────── changes → lint / test / sécurité (parallèle) → CI status
    └── E2E ─────────── Playwright (stack Docker complet)
              │ workflow_run (succès uniquement)
              ▼
      build-push-deploy ── build → GHCR → deploy SSH

workflow_dispatch ──────► build-push-deploy  (manuel, bypass E2E)
```

---

## Production

L'application tourne sur un VPS derrière un reverse proxy Traefik partagé, avec des images buildées en CI et stockées dans GHCR : pas de code source ni d'étape de build sur le serveur. Voir [docs/operations.fr.md](docs/operations.fr.md) pour le stack complet, le pipeline CI/CD et la procédure de déploiement.

---

## Endpoints API

Routes REST sous `/api`, toutes protégées par Sanctum (cookie de session pour l'application web, token Bearer pour les scripts) sauf `/api/login` et le relais d'erreurs Sentry. Référence complète, avec l'exemple de filtrage `/api/stats`, dans [docs/api/api_endpoints.fr.md](docs/api/api_endpoints.fr.md).

---

## Installation

**Prérequis** : PHP >= 8.3 (`pdo_pgsql`, `pdo_sqlite` pour les tests, `xml`, `mbstring`, `fileinfo`, `pcov`), Composer >= 2, Node.js >= 18, Docker (pour PostgreSQL)

```bash
git clone https://github.com/MarvinLeRouge/Summit-Stats.git && cd Summit-Stats
composer install && npm install
cp .env.example .env
# Renseigner APP_USER_NAME, APP_USER_EMAIL, APP_USER_PASSWORD, DB_PASSWORD
php artisan key:generate
# ⚠️ Créer manuellement .env.testing avec DB_DATABASE=:memory: (non committé)
docker compose up -d postgres            # PostgreSQL 16 sur 127.0.0.1:5433
php artisan migrate
php artisan db:seed --class=UserSeeder   # crée l'utilisateur défini dans .env
php artisan serve                         # → http://localhost:8000
npm run dev                               # → http://localhost:5173 (HMR)
```

---

## Docker

Un stack de développement complet est fourni via Docker Compose :

| Service | Description | Port hôte |
|---|---|---|
| `nginx` | Serveur web | via Traefik |
| `app` | PHP-FPM (Laravel) | non exposé |
| `postgres` | PostgreSQL 16 | `127.0.0.1:5433` |
| `redis` | Redis 7 | `127.0.0.1:6379` |
| `queue` | Worker de file Laravel | non exposé |
| `vite` | Serveur Vite (HMR), à la demande : `docker compose --profile vite up -d vite` | `127.0.0.1:5174` |

**Prérequis :** une instance Traefik locale doit être en cours d'exécution et attachée au réseau Docker `traefik-public`. Ajouter l'entrée suivante dans `/etc/hosts` :

```
127.0.0.1 summit-stats.marvinlerouge.local
```

```bash
cp .env.example .env
# Renseigner APP_USER_NAME, APP_USER_EMAIL, APP_USER_PASSWORD et DB_PASSWORD
docker compose up -d --build
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed --class=UserSeeder   # crée l'utilisateur défini dans .env
docker compose run --rm vite sh -c "npm ci --prefer-offline && npm run build"   # assets compilés dans public/build
```

L'application est alors disponible sur `http://summit-stats.marvinlerouge.local`. Elle sert les assets compilés : relancer la ligne de build ci-dessus après une modification du frontend. `vite` ne démarre pas avec la stack : tant qu'il tourne, Laravel charge les assets depuis ce serveur et la CSP stricte (`script-src 'self'`) les bloque, la page reste blanche.

> Note : PostgreSQL est utilisé dans Docker. SQLite (`:memory:`) est réservé aux tests unitaires et feature.

---

## Contexte

Projet personnel à double vocation :

- **Autoformation** : architecture en couches services (TDD, responsabilité unique, injection de dépendances), algorithmes géospatiaux (Haversine, lissage par moyenne glissante, segmentation de traces GPS), et outillage moderne (Laravel 13, Vue.js 3 Composition API, Pinia, Chart.js, Pest, GitHub Actions)
- **Portfolio** : démonstration d'une approche structurée, testée et documentée, du cadrage jusqu'à la CI

---

## 🗂️ Classes de pente

| Class | Label | Intervalle |
|---|---|---|
| `lt5`   | Plat     | < 5 %       |
| `5_15`  | Modéré   | 5 % à 15 %  |
| `15_25` | Pentu    | 15 % à 25 % |
| `25_35` | Raide    | 25 % à 35 % |
| `gt35`  | Extrême  | > 35 %      |

---

## 🛠️ Stack technique

| Couche | Technologie |
|---|---|
| Backend | ![Laravel](https://img.shields.io/badge/Laravel_13-FF2D20?logo=laravel&logoColor=white&style=flat-square) ![PHP](https://img.shields.io/badge/PHP_8.5-777BB4?logo=php&logoColor=white&style=flat-square) |
| Database | ![PostgreSQL](https://img.shields.io/badge/PostgreSQL_16-336791?logo=postgresql&logoColor=white&style=flat-square) ![SQLite](https://img.shields.io/badge/SQLite_%3Amemory%3A_(tests)-003B57?logo=sqlite&logoColor=white&style=flat-square) |
| Auth | Laravel Sanctum (login par email et mot de passe) |
| Frontend | ![Vue.js](https://img.shields.io/badge/Vue.js_3-4FC08D?logo=vuedotjs&logoColor=white&style=flat-square) ![Vite](https://img.shields.io/badge/Vite-646CFF?logo=vite&logoColor=white&style=flat-square) |
| Charts | ![Chart.js](https://img.shields.io/badge/Chart.js-FF6384?logo=chartdotjs&logoColor=white&style=flat-square) |
| Map | ![Leaflet](https://img.shields.io/badge/Leaflet-199900?logo=leaflet&logoColor=white&style=flat-square) |
| State | ![Pinia](https://img.shields.io/badge/Pinia-FFD859?logo=pinia&logoColor=black&style=flat-square) |
| Tests backend | ![Pest](https://img.shields.io/badge/Pest-8A2BE2?style=flat-square), TDD strict sur le pipeline GPX |
| Tests frontend | ![Vitest](https://img.shields.io/badge/Vitest-6E9F18?logo=vitest&logoColor=white&style=flat-square) + Vue Test Utils |
| Tests E2E | ![Playwright](https://img.shields.io/badge/Playwright-2EAD33?logo=playwright&logoColor=white&style=flat-square) (Chromium) |
| PHP linting | ![Pint](https://img.shields.io/badge/Laravel_Pint-FF2D20?logo=laravel&logoColor=white&style=flat-square) (PSR-12) |
| JS linting | ![ESLint](https://img.shields.io/badge/ESLint-4B32C3?logo=eslint&logoColor=white&style=flat-square) ![Prettier](https://img.shields.io/badge/Prettier-F7B93E?logo=prettier&logoColor=black&style=flat-square) |
| Infrastructure | ![Docker](https://img.shields.io/badge/Docker-2496ED?logo=docker&logoColor=white&style=flat-square) ![Nginx](https://img.shields.io/badge/Nginx-009639?logo=nginx&logoColor=white&style=flat-square) PHP-FPM |
| Production | ![Traefik](https://img.shields.io/badge/Traefik-24A1C1?logo=traefikproxy&logoColor=white&style=flat-square) reverse proxy + TLS Let's Encrypt |
| Pre-commit | ![Husky](https://img.shields.io/badge/Husky-000000?style=flat-square&logo=git&logoColor=white) + lint-staged (auto-fix sur les fichiers stagés) |
| CI | ![GitHub Actions](https://img.shields.io/badge/GitHub_Actions-2088FF?logo=githubactions&logoColor=white&style=flat-square) ![Codecov](https://img.shields.io/badge/Codecov-F01F7A?logo=codecov&logoColor=white&style=flat-square) |
| CD | ![GHCR](https://img.shields.io/badge/GHCR-181717?logo=github&logoColor=white&style=flat-square) GitHub Container Registry |

---

## 🔐 Considérations multi-utilisateurs

Summit Stats est actuellement un outil privé mono-utilisateur, par conception (voir [SECURITY.fr.md](docs/i18n/fr/SECURITY.fr.md)). Un audit de sécurité (OWASP Top 10:2025 + ASVS 5.0) a identifié trois points acceptables dans ce modèle mono-utilisateur mais qui **devront** être traités avant que la Phase 2 de la roadmap (partage en lecture seule) n'introduise une seconde identité :

- **Stockage du token Sanctum** : résolu par FEAT-006. L'application web s'authentifie par la session SPA Sanctum : un cookie HttpOnly illisible par les scripts, avec vérification CSRF (`statefulApi()` dans `bootstrap/app.php`). Plus aucun token n'est stocké dans le navigateur ; `localStorage` ne garde qu'un indicateur non secret "connecté" pour le routeur.
- **Autorisation au niveau objet (IDOR)** : résolu par FEAT-004 et FEAT-005. Le login identifie l'utilisateur par son email, chaque activité a un propriétaire (`activities.user_id`), `{activity}` ne se résout que vers les activités de l'utilisateur connecté (l'id d'un autre répond 404, voir `routes/api.php`), et la liste comme les stats ne couvrent que ses propres activités.
- **Durée de vie du token** : résolu par FEAT-006. La session web expire après `SESSION_LIFETIME` minutes d'inactivité (120 par défaut) et son identifiant change à chaque login. Les tokens Bearer restent réservés aux scripts (créés par `UserSeeder`, `SANCTUM_TOKEN_EXPIRATION`, 30 jours).

**Lecteurs en lecture seule (Phase 2a, FEAT-007 à FEAT-009).** En plus du propriétaire, l'application a désormais des comptes `viewer`, créés et révoqués en ligne de commande (`php artisan viewer:create`, `viewer:revoke`, aucun endpoint d'inscription). Le propriétaire partage chaque activité avec les lecteurs de son choix depuis sa page de détail ("Partagé avec"). Un lecteur ne voit que les activités partagées avec lui (liste, détail, carte, stats), tout autre id répond 404, et toutes les routes d'écriture (import, modification, suppression, recalcul, partage) répondent 403, contrôlées par `ActivityPolicy`. Les lecteurs ne se voient jamais entre eux et ne voient pas les listes de partage. Le rôle gardé dans le navigateur ne fait que masquer des boutons ; l'API reste l'autorité. Voir l'[ADR 0011](docs/adr/0011-per-viewer-activity-sharing.md).

---

## 🗺️ Roadmap

V1, V2 et V3 sont livrées ; la V4 (durcissement sécurité, partage en lecture seule, déploiement portfolio, refonte design) est en cours. Détail complet dans [docs/roadmap.fr.md](docs/roadmap.fr.md).

---

## 📚 Documentation

- [docs/architecture.fr.md](docs/architecture.fr.md) : structure du dépôt, couches backend, structure frontend
- [docs/product-context.fr.md](docs/product-context.fr.md) : pourquoi ce projet existe
- [docs/operations.fr.md](docs/operations.fr.md) : stack de production, pipeline CI/CD, déploiement
- [docs/design-system.fr.md](docs/design-system.fr.md) : conventions Tailwind, Chart.js et Leaflet
- [docs/api/api_endpoints.fr.md](docs/api/api_endpoints.fr.md) : référence API complète
- [docs/guides/backend_developer_guide.fr.md](docs/guides/backend_developer_guide.fr.md) : conventions backend au quotidien
- [docs/guides/frontend_developer_guide.fr.md](docs/guides/frontend_developer_guide.fr.md) : conventions frontend au quotidien
- [docs/guides/user_guide.fr.md](docs/guides/user_guide.fr.md) : utiliser Summit Stats : import, statistiques, progression
- [docs/adr/](docs/adr/) : architecture decision records (anglais)
- [CONTRIBUTING.fr.md](docs/i18n/fr/CONTRIBUTING.fr.md), [SECURITY.fr.md](docs/i18n/fr/SECURITY.fr.md), [CODE_OF_CONDUCT.fr.md](docs/i18n/fr/CODE_OF_CONDUCT.fr.md)

---

## 📋 Licence

Ce projet est sous licence MIT - voir le fichier [LICENSE](LICENSE) pour plus de détails.
