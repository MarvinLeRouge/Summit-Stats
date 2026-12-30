🇫🇷 Version française | [🇬🇧 English version](../../../CONTRIBUTING.md)

---

# Contribuer à Summit Stats

Il s'agit avant tout d'un projet portfolio personnel. Les contributions externes sont bienvenues mais dans une portée limitée.

## Prérequis

- PHP 8.5+ avec Composer
- Node.js 26 LTS
- Docker (fait tourner PostgreSQL 16 pour le développement)
- Extensions PHP `pdo_pgsql`, et `pdo_sqlite` pour la base de test en mémoire
- [gitleaks](https://github.com/gitleaks/gitleaks) : le hook pre-commit analyse les modifications indexées à la recherche de secrets et refuse de committer s'il est absent

## Installation locale

```bash
git clone https://github.com/MarvinLeRouge/Summit-Stats.git
cd Summit-Stats
composer setup
cp .env.example .env
# Renseigner APP_USER_NAME, APP_USER_EMAIL, APP_USER_PASSWORD, DB_PASSWORD
php artisan key:generate
docker compose up -d postgres   # PostgreSQL 16 sur 127.0.0.1:5433
php artisan migrate
php artisan db:seed --class=UserSeeder
```

Les tests tournent sur une base SQLite en mémoire (`phpunit.xml`), sans configuration supplémentaire.

## Lancer les tests

```bash
php artisan test --coverage --min=85   # tests + couverture
```

## Workflow

1. Forker le dépôt et créer une branche à partir de `main`.
2. Faire la modification, avec des tests qui la couvrent.
3. Commiter en suivant la convention ci-dessous.
4. Pousser et ouvrir une pull request vers `main`.
5. La CI doit passer avant la revue.

## Nommage des branches

| Type | Format |
|---|---|
| Fonctionnalité | `feat/description-courte` |
| Correction | `fix/description-courte` |
| Refactoring | `refactor/description-courte` |
| Tests | `test/description-courte` |
| Documentation | `docs/description-courte` |
| Maintenance | `chore/description-courte` |

Minuscules, kebab-case, sans caractères spéciaux.

## Convention de commit

Suivre [Conventional Commits](https://www.conventionalcommits.org/), impératif, minuscules, sans point final, avec une section `Modified files:` obligatoire :

```
<type>(<scope optionnel>): <résumé court>

Modified files:
- chemin/vers/fichier-a.ext - ce qui a été modifié
- chemin/vers/fichier-b.ext - ce qui a été modifié
```

Types : `feat`, `fix`, `chore`, `docs`, `refactor`, `test`, `style`, `perf`, `ci`.

## Style de code

```bash
vendor/bin/pint --test   # Style PHP (PSR-12)
npm run lint             # ESLint
npm run format           # Prettier
```

La CI rejettera toute pull request qui ne passe pas ces vérifications. PHPDoc obligatoire sur toutes les méthodes PHP publiques, JSDoc sur les composants Vue et les fonctions JS exportées.

## Code de conduite

Ce projet suit un [Code de conduite](CODE_OF_CONDUCT.fr.md). En participant, vous vous engagez à le respecter.

## Licence

En contribuant, vous acceptez que vos contributions soient distribuées sous la licence du projet (voir [LICENSE](../../../LICENSE)).

---

## Pull requests

- Titre : `type(scope): summary (TYPE-NNN)`, le résumé Conventional Commits suivi de l'ID de tâche de la roadmap, 72 caractères maximum.
- Description : les sections de `.github/pull_request_template.md`, dans l'ordre : `Summary`, `After merge` (seulement s'il y a des étapes manuelles), `Test plan`.
- Une tâche par pull request.
- Tout nouveau code doit être testé
