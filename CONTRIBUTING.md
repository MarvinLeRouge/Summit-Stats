[🇫🇷 Version française](docs/i18n/fr/CONTRIBUTING.fr.md) | 🇬🇧 English version

---

# Contributing to Summit Stats

This is primarily a personal portfolio project. External contributions are welcome but limited in scope.

## Prerequisites

- PHP 8.5+ with Composer
- Node.js 26 LTS
- Docker (runs PostgreSQL 16 for development)
- PHP extensions `pdo_pgsql`, and `pdo_sqlite` for the in-memory test database
- [gitleaks](https://github.com/gitleaks/gitleaks): the pre-commit hook scans staged changes for secrets and refuses to commit without it

## Local setup

```bash
git clone https://github.com/MarvinLeRouge/Summit-Stats.git
cd Summit-Stats
composer setup
cp .env.example .env
# Fill in APP_USER_NAME, APP_USER_EMAIL, APP_USER_PASSWORD, DB_PASSWORD
php artisan key:generate
docker compose up -d postgres   # PostgreSQL 16 on 127.0.0.1:5433
php artisan migrate
php artisan db:seed --class=UserSeeder
```

Tests run on an in-memory SQLite database (`phpunit.xml`), no extra configuration is needed.

## Running tests

```bash
php artisan test --coverage --min=85   # tests + coverage
```

## Workflow

1. Fork the repository and create a branch off `main`.
2. Make your change, with tests covering it.
3. Commit following the convention below.
4. Push and open a pull request against `main`.
5. CI must pass before review.

## Branch naming

| Type | Pattern |
|---|---|
| Feature | `feat/short-description` |
| Bug fix | `fix/short-description` |
| Refactor | `refactor/short-description` |
| Tests | `test/short-description` |
| Documentation | `docs/short-description` |
| Chore | `chore/short-description` |

Use lowercase kebab-case. No special characters.

## Commit convention

Follow [Conventional Commits](https://www.conventionalcommits.org/), imperative mood, lowercase summary, no trailing period, with a mandatory `Modified files:` section:

```
<type>(<optional scope>): <short summary>

Modified files:
- path/to/file-a.ext - what was changed
- path/to/file-b.ext - what was changed
```

Types: `feat`, `fix`, `chore`, `docs`, `refactor`, `test`, `style`, `perf`, `ci`.

## Code style

```bash
vendor/bin/pint --test   # PHP style (PSR-12)
npm run lint             # ESLint
npm run format           # Prettier
```

CI will reject any pull request that fails these checks. PHPDoc is required on all public PHP methods, JSDoc on Vue components and exported JS functions.

## Code of Conduct

This project follows a [Code of Conduct](CODE_OF_CONDUCT.md). By participating, you are expected to uphold it.

## License

By contributing, you agree that your contributions will be licensed under the project's license (see [LICENSE](LICENSE)).

---

## Pull requests

- Title: `type(scope): summary (TYPE-NNN)`, the Conventional Commits summary plus the roadmap task ID, 72 characters at most.
- Description: the sections of `.github/pull_request_template.md`, in order: `Summary`, `After merge` (only when there are manual steps), `Test plan`.
- One task per pull request.
- All new code must have tests
