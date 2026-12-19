# Respect dashboard

The admin portal of Respect: factories publish notices, tips, training, quizzes and satisfaction surveys to their
workers' phones, answer grievances, and read the results. Brands see the factories they buy from, read-only.

Laravel 11, PHP 8.2, MariaDB, Blade on the Materialize template, jQuery DataTables. The dashboard **owns the shared
database schema**: the mobile API (`../respect-app-api`) has no migrations of its own.

Local setup, accounts and passwords: [`../CREDENTIALS.md`](../CREDENTIALS.md).

```powershell
composer install; pnpm install
php artisan migrate:fresh --seed     # schema + small demo data set
pnpm build                           # or: pnpm dev
php artisan serve --port=8001
php artisan test                     # uses the respect_dashboard_test database
vendor/bin/pint                      # code style (Laravel preset, pint.json)
```

## Background work (Excel and push)

Every Excel upload or download and every content push runs in a queue worker; the request answers at once (HTTP 202).
A progress panel (bottom right, `resources/js/background-tasks.js`) polls `/background-tasks` and shows queued, processing,
progress, failure details and the Download button. Tasks live in `background_tasks`; files expire after 24 hours
(`php artisan tasks:prune`, scheduled hourly). Limits are in `config/tasks.php` (50,000 rows per file by default).

Workers are required: `queue:work database --queue=push,default` and `queue:work files --queue=files`. Production setup with
Supervisor: `deploy/supervisor/respect-workers.conf` and `docs/QUEUE-WORKERS.md`.

## How it fits together

### Tenancy: the current factory

Everything a user sees belongs to one factory at a time. `users.factory_id` is the factory the user is working in:

| `factory_id` | Meaning |
|---|---|
| a factory id | Inside that factory: lists, figures and new content belong to it |
| `0` | The platform-wide view (users who can enter every factory). Lists show all factories; content published here goes to every factory |
| `null` | No factory chosen yet (brands, before they pick one) |

`users.is_choosing_factory` sends a user to the factory chooser on their next page load.

`App\Support\Tenancy\FactoryContext` is the only place that interprets this. Controllers ask it instead of reading
`factory_id`:

* `scope($query, $column)` limits a query to the current factory (the platform view sees everything);
* `authorizeRecord($factoryId)` / `owns()` answer 404 for records of another factory (no IDOR);
* `canAccess($id)`, `accessibleFactories()`, `enter()`, `showChooser()`, `enterPlatform()` drive the chooser;
* `id()`, `factory()`, `timezone()`, `now()` give the current factory and its clock.

### Roles and permissions

Each user has one role (`users.roleId` → `roles.roleId`). A role grants permissions (`permission_role`). The
built-in role ids are shared with the mobile API: 1 Super Admin, 2 Factory Admin, 3 Employee, 4 Brand. More roles
can be added on the **Roles & Permissions** page (`/roles`, needs `roles.manage`).

* The catalogue of permissions is `config/permissions.php`, grouped by module. `php artisan permissions:sync`
  writes it to the database (the migrations and `RoleSeeder` run it too) and gives the built-in roles their
  defaults the first time.
* The Super Admin role is locked: it always holds every permission, including new ones.
* Every permission is a Gate ability (`AppServiceProvider`), so code checks names only:
  `->middleware('can:notices.manage')` on routes, `permission:a,b` (any of) for shared endpoints,
  `@can('notices.manage')` in Blade, `$user->can(...)` in PHP. **Never compare role ids** to decide access.
* Factory reach is a permission too: `factories.access-all` (every factory and the platform view),
  `factories.access-assigned` (the factories listed in `users.factories`), or neither (own factory only).
* `dashboard.access` decides who may sign in at all (`EnsureDashboardAccess` signs everyone else out).
* The sidebar (`resources/menu/verticalMenu.json`) declares `permission` and optional `context`
  (`factory` | `platform`) per item; `App\Support\Navigation\Menu` filters it.

### Code layout

```
app/Http/Controllers
  Dashboard/      AnalyticsController (home + factory chooser)
  Organisation/   factories, departments, sections, factory switching
  People/         employees, factory admins, brands, platform user list
  Content/        ContentController (template method) + Notice, Tip, Training, Quiz, SatisfactionSurvey;
                  QuestionController + quiz/survey questions; survey report; attendance export
  Grievance/      tickets and their conversation
  Administration/ roles and permissions
  Account/        the signed-in user's profile and password
app/Services      FirebaseService (push), Analytics/FactoryStats, Media/ImageStore,
                  Notifications/NotificationBadges (unread counters for the app)
app/Support       Tenancy/FactoryContext, Authorization/PermissionSynchronizer, DataTables/DataTable,
                  Navigation/Menu, Security/DeletionConfirmation
resources/js      one script per management page + shared/dashboard.js (escaping, alerts, busy state)
```

* **Lists** use `App\Support\DataTables\DataTable`: server-side paging, search over whitelisted columns, sorting by
  column *name* through a whitelist (positions or SQL in the request are ignored). Response:
  `{draw, recordsTotal, recordsFiltered, code, data}`.
* **Content modules** share `ContentController`: `POST {module}-list` with `id=-1` creates, any other id updates
  (answers `"Created"` / `"Updated"`), `DELETE {module}-list/{id}` answers 204. Creating sends the push
  notification and raises the unread badge of the targeted workers; deleting lowers it.
* **Uploads** go through `ImageStore`: images only, 5 MB, stored under `public/images` with a random name.
* **Deleting a factory or a brand** needs a 4-digit code that `DeletionConfirmation` mails to the signed-in user
  (hashed in the session, 10 minutes, single use).
* **Push**: `FirebaseService` reads the key from `FIREBASE_CREDENTIALS` (default
  `storage/respect-79093-d096b1df81e2.json`, git-ignored). Without the file, pushes are logged and skipped.

### Upgrading an existing database

A database created before these migrations already has the tables of the four `2024_01_01_*` baseline migrations.
Record them as run once, then migrate:

```sql
INSERT INTO migrations (migration, batch) VALUES
 ('2024_01_01_000000_create_framework_tables', 1), ('2024_01_01_000100_create_organisation_tables', 1),
 ('2024_01_01_000200_create_content_tables', 1), ('2024_01_01_000300_create_worker_activity_tables', 1);
```

```powershell
php artisan migrate
```

The `2026_12_16_*` migrations add the permission tables, move the legacy "choosing a factory" flag out of
`users.section` into `users.is_choosing_factory`, move factory admins who worked platform-wide (`factory_id = 0`)
to a new "Group Admin" role, and add `factorys.imageUrl`.
