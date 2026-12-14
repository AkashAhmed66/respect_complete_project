# Respect API

Laravel 11 JSON API for the Respect worker mobile app (notices, tips, trainings, quizzes, satisfaction surveys,
grievance tickets with chat, profile). It shares one database with the admin dashboard (`../workerappdashboard`),
which publishes all content.

| Doc | What |
|---|---|
| [`docs/API.md`](docs/API.md) | The v1 contract: endpoints, JSON shapes, error codes, pagination, idempotency |
| [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) | Design decisions, scaling & availability, operations, known limits |
| [`.env.example`](.env.example) | Every setting, with production defaults |

## Run locally (XAMPP)

```powershell
composer install
copy .env.example .env      # then set DB_*, APP_KEY (php artisan key:generate), CACHE_STORE=database, LOG_CHANNEL=single
php artisan serve --host=0.0.0.0 --port=8000
```

Do **not** run `php artisan migrate` against a database that was not created from this schema blindly: the project's
migration baseline is `database/schema/mysql-schema.sql` (the real shared schema) plus the additive
`2026_12_15_000000_add_api_indexes` migration, which is safe to run on the real database.

## Test

```powershell
# a separate database is used: mysql -uroot -e "CREATE DATABASE respect_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
$env:PATH += ";C:\xampp\mysql\bin"     # Laravel uses the mysql client to load the schema
php vendor/bin/phpunit
vendor/bin/pint --test
```

## Production-like stack (Docker)

```bash
export APP_KEY=$(php artisan key:generate --show --no-ansi)
docker compose -f deploy/docker-compose.yml up -d --build --scale app=3     # nginx + 3 php-fpm + redis + mariadb
docker compose -f deploy/docker-compose.yml exec app php artisan migrate --force
curl localhost:8080/api/v1/health
```

## Versions

* `/api/v1/*` – current, authenticated, documented.
* `/api/*` (pre-v1) – deprecated compatibility for already-installed app versions; switch off with
  `LEGACY_API_ENABLED=false` after they are retired.
