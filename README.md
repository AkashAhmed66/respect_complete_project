# Respect

Respect connects garment-factory workers with their factory's management. Admins publish notices, tips, training,
quizzes and satisfaction surveys to workers' phones and answer workers' grievances. Brands can follow the factories
they buy from, read-only.

The system has three projects in this repository. They share one database.

| Project | Folder | What it is | Runs at (local) |
|---|---|---|---|
| Admin dashboard | [`respect-dashboard/`](respect-dashboard/) | Laravel 11 web portal for super admins, factory admins and brands. **Owns the database schema** (migrations and seeders) | http://localhost:8001 |
| Mobile API | [`respect-app-api/`](respect-app-api/) | Laravel 11 JSON API used by the mobile app. Has no migrations of its own | http://localhost:8000/api/v1 |
| Worker app | [`respect/`](respect/) | React Native app (Android and iOS) for factory workers | Android emulator / device |

```
  Worker app ──HTTP──▶ Mobile API  (:8000) ──┐
                                             ├──▶ MariaDB / MySQL, database "respect" (:3306)
  Browser ────HTTP──▶ Dashboard   (:8001) ──┘
                          │
                          └── Firebase Cloud Messaging ──▶ push notifications to the worker app
```

* The dashboard and the API read and write the **same tables**, so content an admin publishes appears in the app at
  once.
* The app never talks to the database; it only calls the API.
* Schema changes are made **only** as new migrations in `respect-dashboard/database/migrations`.

Accounts, passwords and seeded data for local development are listed in [`CREDENTIALS.md`](CREDENTIALS.md).

---

## 1. Prerequisites

| Tool | Version | Needed for |
|---|---|---|
| PHP | 8.2 or newer, with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `intl` | Dashboard, API |
| Composer | 2.x | Dashboard, API |
| MariaDB 10.4+ or MySQL 8 | XAMPP is the simplest on Windows | Database |
| Node.js | 22.11 or newer | Dashboard assets, worker app |
| pnpm | 9 or newer (`npm install -g pnpm`) | Dashboard assets |
| JDK | 17 | Android build |
| Android Studio | SDK 36, an emulator (API 24 or newer) | Worker app |
| Xcode + CocoaPods | macOS only | Worker app on iOS |

On Windows, XAMPP provides PHP 8.2 and MariaDB in one install. Start only **MySQL** from the XAMPP control panel;
Apache is not used. Add `C:\xampp\php` and `C:\xampp\mysql\bin` to your `PATH` so `php` and `mysql` work in a
terminal.

Docker is **not** needed to run the projects locally (see [section 8](#8-docker-optional)).

---

## 2. Get the code

```powershell
git clone https://github.com/AkashAhmed66/respect_complete_project.git C:\projects\test\worker
cd C:\projects\test\worker
```

Use a path that starts with an upper-case `C:\`. Metro (the React Native bundler) fails to index files when the
drive letter is lower case.

---

## 3. Database

Create one empty database. Both Laravel apps use it.

```powershell
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS respect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
```

With XAMPP the user is `root` with an empty password on `127.0.0.1:3306`. If yours differs, change the `DB_*` lines
in both `.env` files below.

The tables and demo data are created by the dashboard in the next step.

---

## 4. Admin dashboard (`respect-dashboard`)

```powershell
cd C:\projects\test\worker\respect-dashboard
composer install
copy .env.example .env
php artisan key:generate
pnpm install
pnpm build
php artisan migrate --seed
php artisan serve --host=0.0.0.0 --port=8001
```

Open http://localhost:8001 and sign in as `superadmin@respect.test` / `Admin@12345` (other accounts are in
[`CREDENTIALS.md`](CREDENTIALS.md)).

**What these steps do:**

* `.env.example` already points at the `respect` database with XAMPP defaults (`DB_CONNECTION=mysql`,
  `DB_USERNAME=root`, empty password).
* `pnpm build` compiles the CSS and JavaScript into `public/build`. Run it again after changing anything in
  `resources/`, or keep `pnpm dev` running while you work for live reload.
* `php artisan migrate --seed` creates every table (including the API's) and fills a small demo data set:
  2 factories, demo admins, a brand, 2 workers and some content. It also writes the permission list and the
  default permissions of the four built-in roles.
* To wipe the database and start again: `php artisan migrate:fresh --seed`.

**Optional settings in `respect-dashboard/.env`:**

| Setting | Purpose |
|---|---|
| `MAIL_MAILER=log` (default) | Emails are written to `storage/logs/laravel.log` instead of being sent. Deleting a factory or a brand mails a 4-digit code; find it there. Use real SMTP settings in production |
| `FIREBASE_CREDENTIALS` | Path to the Firebase service-account key used to send push notifications. Defaults to `storage/respect-79093-d096b1df81e2.json`. Without the file, pushes are logged and skipped; everything else works |

**Quizzes and satisfaction surveys start as drafts.** A new one is saved as a draft: workers do not see it and nobody
is notified. Add its questions (several can be written and saved in one go), then publish it from the list or from
its Questions page; only then does it appear in the app and the push notification go out. Everything created before
this existed stays live. The draft flag is a dashboard migration (`php artisan migrate`), so run it before deploying the
API, which hides drafts from workers.

**Formatted text.** Notice, tip and training descriptions, and grievance details written in the dashboard, use a rich text editor (Quill, bundled: free, no key, nothing loaded from the internet) with headings, bold, italic, underline, strike-through, text and highlight colours, lists, quotes, alignment and links. The formatted copy is cleaned on the server to a small fixed set of tags (App\Support\Text\RichText) and stored in `description_html` / `details_html` (dashboard migration `2026_12_23`, run it before deploying the API). The plain column keeps the same text without formatting, so lists, searches, Excel exports, push notification text and app versions before 35 keep working unchanged; the API sends both (`description` and `description_html`) and app version 35 and later draws the formatted one. Beyond the basics the editor offers font sizes, sub/superscript, indents and nested lists, checklists, call-out boxes (info, tip, warning, danger), a divider, button links, YouTube cards, pictures (uploaded to the shared images folder, max 12 per text, 5 MB each) and simple tables (up to 30 rows by 6 columns), plus full-screen writing, markdown-style shortcuts (`## `, `> `, `---`, `**bold**`), emoji, ready-made and personal templates, and an unsaved-text draft kept in the browser. Every format has exactly one counterpart in the stored tags and in the app; anything the editor or a request sends beyond that is dropped by the server. Grievances written by workers in the app stay plain text.

**Super admin: posting to chosen factories.** In the platform view ("All Factories") a super admin posts notices, tips, trainings, quizzes and surveys to **everyone**, or to **chosen factories, each with some (or all) of its departments**. Such an item is stored once: `factory_id = -1` plus one `content_targets` row per factory (migration `2026_12_24`, run it before deploying the API); `factory_id = 0` is still everyone. The API shows it to a worker whose factory is a target and whose department is listed (a target with no departments is the whole factory), unread badges and push notifications follow the same audience, and the publish time is stamped for the factory that is furthest behind so every factory counts it as published at once. Everything a super admin posts (in any view) carries `by_platform`: the author is pre-filled with "Super Admin", the app shows a **Super Admin** tag, and the factory's own admins see it in their lists but cannot edit, delete or publish it (only a super admin can). A super admin can also **send a grievance** to chosen workers (Grievances page, "Send a grievance"): each worker gets their own grievance conversation in the app, from the Super Admin, with a badge and a push, and can reply to it.

**Push notifications.** Publishing sends one push per worker device (FCM, 500 per call), to the workers of the chosen
departments only. The message carries only what the app reads and is shortened to fit Firebase's 4 KB limit (a very long
description is cut with "…" and the message gets `truncated=1`). Firebase's answer is read for every device: tokens it
reports as dead are cleared, and each publish is recorded in `push_deliveries` (devices meant for, accepted, failed,
cleared) so "did everyone get it?" has an answer. Run `php artisan migrate` to create that table. Publishing no longer sends anything itself: it queues a job (queue `push`) that fans the devices out in chunks of 500, so
a factory with thousands of workers does not slow the request. Progress is tracked on the `push_deliveries` row. This needs a
queue worker (see `respect-dashboard/docs/QUEUE-WORKERS.md`).

**Lists can be filtered and downloaded.** The notice, tips, training, quiz and survey lists (like grievances and
employees) have a filter bar (author, department, publish date, category or status) and a **Download** button that
exports exactly what the filters and search show, as Excel.

**Roles and permissions:** what each role can do is set on the dashboard's *Roles & Permissions* page (Super Admin
only), not in code. The list of permissions is in `config/permissions.php`; after editing it run
`php artisan permissions:sync`. More detail is in [`respect-dashboard/README.md`](respect-dashboard/README.md).

---

## 5. Mobile API (`respect-app-api`)

```powershell
cd C:\projects\test\worker\respect-app-api
composer install
copy .env.example .env
php artisan key:generate
```

`.env.example` is set up for this machine (XAMPP `root` user, `respect` database, database cache and queue, no
Redis), so the copied `.env` works as it is. Each line that differs in production says so in a `# Production:`
comment. The lines you are most likely to change:

```dotenv
DB_USERNAME=root
DB_PASSWORD=

# Share uploaded images with the dashboard (see below). Adjust the path if the project is not in C:\projects\test\worker.
IMAGE_DISK_PATH=C:/projects/test/worker/respect-dashboard/public/images
IMAGE_BASE_URL=http://10.0.2.2:8001/images
```

Then start it:

```powershell
php artisan serve --host=0.0.0.0 --port=8000
```

Check it at http://localhost:8000/api/v1/health.

**Do not run migrations in the API.** It has none; the schema comes from the dashboard (step 4).

**Why the image settings matter:** images uploaded in the dashboard are saved in
`respect-dashboard/public/images`, and photos workers attach to grievances are saved by the API. Pointing
`IMAGE_DISK_PATH` at the dashboard's folder keeps all images in one place, so both sides can show them.
`IMAGE_BASE_URL` is the address the **phone** uses to load them: `10.0.2.2` is how the Android emulator reaches
your PC. Use your PC's LAN IP for a real device, or `localhost` for the iOS simulator. Without these settings the
API serves only its own `public/images` folder.

`--host=0.0.0.0` makes the API reachable from the emulator and from devices on your network.

---

## 6. Worker app (`respect`)

The API (step 5) must be running.

### Android

**Run every command in this section from the `respect` folder, not the repository root.** The root has no
`package.json`; there `npx react-native` downloads an unrelated copy and prints "react-native depends on
@react-native-community/cli". The app's own copy is installed by `npm install` below.

1. Make `adb` available (once). It lives in the Android SDK's `platform-tools` folder, which Android Studio does
   not add to `PATH`. For the current terminal:

   ```powershell
   $env:ANDROID_HOME = "$env:LOCALAPPDATA\Android\Sdk"
   $env:Path += ";$env:ANDROID_HOME\platform-tools"
   adb version        # prints "Android Debug Bridge version ..."
   ```

   To keep it for every new terminal, add the same folder to your user `Path` and set `ANDROID_HOME` in
   Windows *Settings → System → About → Advanced system settings → Environment Variables*, then open a new terminal.
2. Start an emulator from Android Studio (Device Manager), or from a terminal:
   `& "$env:ANDROID_HOME\emulator\emulator.exe" -avd Pixel_6_Pro` (list yours with `emulator -list-avds`).
   Wait until the home screen shows, and check `adb devices` lists it as `device`.
3. Install, create the app's settings file, and start Metro:

```powershell
cd C:\projects\test\worker\respect
npm install
copy .env.example .env
npx react-native start
```

In a second terminal (with `adb` on its `PATH`, as in step 1):

```powershell
cd C:\projects\test\worker\respect
adb reverse tcp:8081 tcp:8081
npx react-native run-android
```

`run-android` builds and installs the app. It is needed the first time and after native changes (new native
libraries, `android/` edits). Otherwise keep Metro running and reload the app (press `r` in the Metro terminal).

Sign in with phone `01700000003` (or `worker@respect.test`) and password `Worker@12345`.

### iOS (macOS only)

```bash
cd respect
npm install
cp .env.example .env
cd ios && pod install && cd ..
npx react-native run-ios
```

### Which API the app calls (`respect/.env`)

The app reads its settings from `respect/.env` (template with explanations: `respect/.env.example`). Leave out
`/api/v1`; the app adds it.

| Setting | Used by | Default |
|---|---|---|
| `DEV_API_URL_ANDROID` | Debug builds on the Android emulator (`10.0.2.2` is the PC running it) | `http://10.0.2.2:8000` |
| `DEV_API_URL_IOS` | Debug builds on the iOS simulator | `http://localhost:8000` |
| `DEV_API_URL_OVERRIDE` | Debug builds on both platforms, instead of the two above (physical phones) | empty |
| `DEV_IMAGES_URL` | Images in push notifications, debug builds | `<API address>/images` |
| `PROD_API_URL` | Release builds (must be `https`) | the hosted API |
| `PROD_IMAGES_URL` | Images in push notifications, release builds | `<PROD_API_URL>/images` |
| `API_TIMEOUT_MS` | How long a request may take before the app shows a network error | `20000` |

The values are built into the app, so anyone with the APK can read them: never put passwords or keys in this
file. A missing or malformed value falls back to the default, and debug builds show a warning naming the line.

**After changing `.env`, restart Metro with `npx react-native start --reset-cache`.** Otherwise the app keeps the
old values.

**Physical Android device:** either run `adb reverse tcp:8000 tcp:8000` and set
`DEV_API_URL_OVERRIDE=http://localhost:8000`, or set it to your PC's LAN IP (for example
`http://192.168.1.20:8000`) with the device on the same Wi-Fi.

### Push notifications

Receiving pushes needs the real `android/app/google-services.json` from the Firebase console (the file in the repo
is a placeholder) and, on iOS, `GoogleService-Info.plist`. The app works without them; only pushes are missing.

---

## 7. Daily start

Once everything is installed, start four things (one terminal each):

```powershell
# 1. XAMPP control panel: start MySQL

# 2. Mobile API
cd C:\projects\test\worker\respect-app-api;  php artisan serve --host=0.0.0.0 --port=8000

# 3. Dashboard (+ queue workers for push and Excel upload/download, each in its own terminal)
cd C:\projects\test\worker\respect-dashboard; php artisan serve --host=0.0.0.0 --port=8001
#    php artisan queue:work database --queue=push,default
#    php artisan queue:work files --queue=files --timeout=1800

# 4. Worker app (emulator running)
cd C:\projects\test\worker\respect; npx react-native start
#    first time / after native changes, in another terminal:
#    adb reverse tcp:8081 tcp:8081; npx react-native run-android
```

After pulling new code:

```powershell
cd respect-dashboard; composer install; pnpm install; pnpm build; php artisan migrate
cd ..\respect-app-api; composer install
cd ..\respect; npm install
```

---

## 8. Docker (optional)

Nothing above uses Docker. Two Docker setups exist in the repository:

* **`respect-app-api/deploy/docker-compose.yml`** is a production-like stack for load testing the API: nginx on
  port 8080, several API containers, Redis, and its **own empty MariaDB** (user and password `respect`). It does not
  include the dashboard or the app, and it does not use your local database.

  ```powershell
  cd respect-app-api
  $env:APP_KEY = php artisan key:generate --show --no-ansi
  docker compose -f deploy/docker-compose.yml up --build --scale app=3
  ```

  Its database starts empty. To fill it, publish the `db` container's port 3306 to your PC, point the dashboard's
  `.env` at it and run `php artisan migrate --seed` in `respect-dashboard`.
* **`respect-dashboard/docker-compose.yml`** and `respect-dashboard/docker/` are Laravel Sail files left over from
  the dashboard's template. They are not maintained or used.

---

## 9. Tests and code style

Tests wipe their database, so each suite has its own database whose name ends in `_test`. Create them once:

```powershell
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS respect_dashboard_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS respect_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
```

| Project | Command | Notes |
|---|---|---|
| Dashboard | `php artisan test` | Uses `respect_dashboard_test` (set in `phpunit.xml`); refuses to run on any database not ending in `_test` |
| Dashboard style | `vendor/bin/pint --test` | Laravel preset (`pint.json`) |
| API | `php vendor/bin/phpunit` | Uses `respect_test`, which must be migrated from the dashboard first (below) |
| API style | `vendor/bin/pint --test` | |
| Worker app | `npm test`, `npx tsc --noEmit`, `npm run lint` | Jest, TypeScript, ESLint/Prettier |

Prepare the API test database (repeat after new dashboard migrations):

```powershell
cd respect-dashboard
$env:DB_DATABASE="respect_test"; php artisan migrate:fresh --force; Remove-Item Env:DB_DATABASE
```

---

## 10. Troubleshooting

| Problem | Fix |
|---|---|
| Dashboard shows "Unable to locate file in Vite manifest" | Run `pnpm build` in `respect-dashboard` (or `pnpm dev`) |
| `SQLSTATE[HY000] [2002]` connection refused | MySQL is not running in XAMPP, or `DB_HOST`/`DB_PORT` are wrong |
| `Unknown database 'respect'` | Run the `CREATE DATABASE` command from step 3 |
| `Table ... doesn't exist` in the API | Run `php artisan migrate --seed` in **the dashboard**, not the API |
| Employee cannot sign in to the dashboard | Intended: workers use the mobile app only |
| `npx react-native` asks to install `react-native@...` or says it depends on `@react-native-community/cli` | You are not in the `respect` folder. `cd C:\projects\test\worker\respect`, run `npm install`, and try again |
| `adb` is not recognized | Add the SDK's `platform-tools` folder to `PATH` (step 1 of the Android instructions in section 6) |
| App shows "network error" on the emulator | Start the API with `--host=0.0.0.0 --port=8000`; check http://localhost:8000/api/v1/health on the PC |
| App shows "network error" on a physical phone | Set `DEV_API_URL_OVERRIDE` in `respect/.env` (step 6), then restart Metro with `--reset-cache` |
| App still calls the old address after editing `respect/.env` | Restart Metro with `npx react-native start --reset-cache`, then reload the app |
| App images do not load | Set `IMAGE_BASE_URL` / `IMAGE_DISK_PATH` in the API `.env` (step 5) |
| Metro cannot find files / "unable to resolve module" | Open the project through an upper-case `C:\` path; restart Metro with `npx react-native start --reset-cache` |
| No deletion-code email | With `MAIL_MAILER=log`, the code is in `respect-dashboard/storage/logs/laravel.log` |
| Pushes not sent | The Firebase key file is missing (dashboard) or `google-services.json` is a placeholder (app) |

---

## 11. Upgrading an existing (production) database

A database that existed before the dashboard owned the schema already has the baseline tables. Mark the four
baseline migrations as run once, then migrate. The SQL and details are in
[`respect-dashboard/README.md`](respect-dashboard/README.md#upgrading-an-existing-database). **Back up the database
first.**

---

## Further reading

| Document | Contents |
|---|---|
| [`CREDENTIALS.md`](CREDENTIALS.md) | Local accounts, passwords, seeded data, third-party keys |
| [`respect-dashboard/README.md`](respect-dashboard/README.md) | Dashboard architecture: tenancy, roles and permissions, code layout |
| [`respect-app-api/README.md`](respect-app-api/README.md) | API overview, tests, Docker stack |
| [`respect-app-api/docs/API.md`](respect-app-api/docs/API.md) | API v1 contract |
| [`respect-app-api/docs/ARCHITECTURE.md`](respect-app-api/docs/ARCHITECTURE.md) | API design, scaling, operations |
| [`respect/README.md`](respect/README.md) | Worker app architecture and commands |
| `db-backups/` | Database dumps taken during the rebuild (`respect-before-rebuild.sql` contains real user data) |
