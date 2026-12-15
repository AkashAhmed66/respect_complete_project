# Respect API

Laravel 11 JSON API for the Respect worker mobile app (notices, tips, trainings, quizzes, satisfaction surveys,
grievance tickets with chat, profile). It shares one database with the admin dashboard (`../respect-dashboard`),
which publishes all content.

| Doc | What |
|---|---|
| [`docs/API.md`](docs/API.md) | The v1 contract: endpoints, JSON shapes, error codes, pagination, idempotency |
| [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) | Design decisions, scaling & availability, operations, known limits |
| [`.env.example`](.env.example) | Every setting: local (XAMPP) values, with the production value in each `# Production:` comment |

## Run locally (XAMPP)

```powershell
composer install
copy .env.example .env      # ready for XAMPP (root user, `respect` database, no Redis)
php artisan key:generate
php artisan serve --host=0.0.0.0 --port=8000
```

`IMAGE_DISK_PATH` / `IMAGE_BASE_URL` point at the dashboard's `public/images` so uploads are shared; adjust the
path if the project lives somewhere other than `C:\projects\test\worker`. For production, follow the
`# Production:` comments (Redis cache and queue, a dedicated database user, `APP_DEBUG=false`, JSON logs).

**This repo has no migrations or seeders.** The database schema and demo data are owned by the admin dashboard:
run `php artisan migrate:fresh --seed` in `../respect-dashboard` (see `CREDENTIALS.md` at the repo root).

## Test

```powershell
# tests use a separate, pre-migrated (NOT seeded) database. Create it from the dashboard, which owns the schema:
#   mysql -uroot -e "CREATE DATABASE respect_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
#   cd ../respect-dashboard; $env:DB_DATABASE="respect_test"; php artisan migrate:fresh --force
# every test runs inside a transaction that is rolled back.
php vendor/bin/phpunit
vendor/bin/pint --test
```

## Production-like stack (Docker)

```bash
export APP_KEY=$(php artisan key:generate --show --no-ansi)
docker compose -f deploy/docker-compose.yml up -d --build --scale app=3     # nginx + 3 php-fpm + redis + mariadb
# the schema comes from the dashboard: see the note in deploy/docker-compose.yml
curl localhost:8080/api/v1/health
```

## Versions

* `/api/v1/*` – current, authenticated, documented.
* `/api/*` (pre-v1) – deprecated compatibility for already-installed app versions; switch off with
  `LEGACY_API_ENABLED=false` after they are retired.
