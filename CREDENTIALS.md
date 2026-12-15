# Respect: local development credentials

> **Development / demo values only.** Every account below is created by the dashboard seeder
> (`respect-dashboard/database/seeders`) on a local database. Do not reuse these passwords anywhere real, and
> change them (or do not seed) on any shared or production server. Keep this repository private.

## Projects

| Project | Folder | What it is | Local address |
|---|---|---|---|
| respect-dashboard | `respect-dashboard/` | Laravel 11 admin portal. **Owns the database schema, migrations and seeders** | http://localhost:8001 |
| respect-app-api | `respect-app-api/` | Laravel 11 JSON API for the mobile app. Has **no** migrations or seeders | http://localhost:8000 (`/api/v1`) |
| respect | `respect/` | React Native worker app | Android emulator (Metro on 8081) |

Both Laravel apps share one database, `respect`.

## Database (XAMPP MariaDB)

| | |
|---|---|
| Host / port | `127.0.0.1` / `3306` |
| Database | `respect` (collation `utf8mb4_unicode_ci`) |
| Username / password | `root` / *(empty)* |
| Test database (API tests) | `respect_test`: migrated, **not** seeded |
| phpMyAdmin | http://localhost/phpmyadmin |

Both `.env` files already point at `respect` (`respect-app-api/.env`, `respect-dashboard/.env`).

## Create or reset the database

The schema and the demo data come only from the dashboard repo:

```powershell
# XAMPP MySQL must be running
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS respect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
cd C:\projects\test\worker\respect-dashboard
php artisan migrate:fresh --seed        # drops every table, recreates the schema, seeds the demo data
```

Schema only (no demo data): `php artisan migrate:fresh`. Add new schema changes as new migrations in the
dashboard, never in the API.

## Seeded accounts

| Where | Role | Login | Password |
|---|---|---|---|
| Dashboard http://localhost:8001 | Super Admin (all factories) | `superadmin@respect.test` | `Admin@12345` |
| Dashboard | Factory Admin (Demo Garments Ltd) | `admin@respect.test` | `Admin@12345` |
| Dashboard | Brand visitor (read-only, factories 1 and 2) | `brand@respect.test` | `Admin@12345` |
| Mobile app (Phone or Email field) | Worker, Production / Sewing | phone `01700000003` or `worker@respect.test` | `Worker@12345` |
| Mobile app | Worker, Quality | phone `01700000005` or `worker2@respect.test` | `Worker@12345` |

Built-in role ids: 1 Super Admin, 2 Factory Admin, 3 Employee, 4 Brand (shown as "Visitor" on databases seeded before
the roles page existed). The mobile API reads the same ids. Employees cannot sign in to the dashboard.

What each role may do is set on the dashboard's **Roles & Permissions** page (Super Admin only), not in code. The
permission list lives in `respect-dashboard/config/permissions.php`; after changing it run
`php artisan permissions:sync` (migrations and the seeder also run it).

Deleting a factory or a brand asks for a 4-digit code emailed to the signed-in user. Locally `MAIL_MAILER=log`, so the
code is in `respect-dashboard/storage/logs/laravel.log` (search for "Verification code").

## Seeded data (kept minimal)

* 2 factories (Demo Garments Ltd = 1, Sample Textiles Ltd = 2), 4 departments, 2 sections, 1 brand.
* For Demo Garments Ltd, published to Production, Quality and HR: 2 notices, 2 tips (5 tip categories), 1 training,
  1 quiz with 3 questions, 1 happiness survey with 2 questions.
* 1 grievance ticket (`RES-000001`) for the demo worker, with an automatic reply and an admin reply, and unread
  badge counts.

## Start everything

```powershell
# 1. XAMPP control panel: start MySQL (Apache is not needed)

# 2. API
cd C:\projects\test\worker\respect-app-api
php artisan serve --host=0.0.0.0 --port=8000

# 3. Dashboard
cd C:\projects\test\worker\respect-dashboard
php artisan serve --host=0.0.0.0 --port=8001

# 4. Mobile app (use a path starting with an upper-case C:\ or Metro cannot index files)
cd C:\projects\test\worker\respect
npx react-native start
# in another terminal, with the emulator running:
adb reverse tcp:8081 tcp:8081
npx react-native run-android      # first build only / after native changes
```

The Android emulator reaches your PC at `10.0.2.2`, so the app calls `http://10.0.2.2:8000/api/v1`.

## Tests

```powershell
# API tests need a migrated, NOT seeded database (each test rolls back its own transaction)
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS respect_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
cd C:\projects\test\worker\respect-dashboard; $env:DB_DATABASE="respect_test"; php artisan migrate:fresh --force
cd ..\respect-app-api; php vendor/bin/phpunit

# Dashboard tests use their own database, respect_dashboard_test (set in phpunit.xml; the tests refuse to run on
# any database whose name does not end in _test, because they wipe it)
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS respect_dashboard_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
cd ..\respect-dashboard; php artisan test
```

## Third-party keys (NOT in the repo, you must supply them)

| Item | Where it goes | Status |
|---|---|---|
| Firebase service-account key (push sending) | `respect-dashboard/storage/respect-79093-d096b1df81e2.json` | Git-ignored. It was committed in the old dashboard repo history: rotate it in Google Cloud |
| `google-services.json` (push receiving) | `respect/android/app/google-services.json` | Placeholder. Download the real file from the Firebase console |
| `GoogleService-Info.plist` (iOS) | `respect/ios/<AppName>/` | Missing |

## More

* API contract: `respect-app-api/docs/API.md`; architecture and operations: `respect-app-api/docs/ARCHITECTURE.md`.
* Production-like stack: `respect-app-api/deploy/docker-compose.yml` (its own throw-away MariaDB, user `respect`/`respect`).
* The original data dump is no longer needed to run the project. A local backup of the previous database is in
  `db-backups/` (git-ignored).
