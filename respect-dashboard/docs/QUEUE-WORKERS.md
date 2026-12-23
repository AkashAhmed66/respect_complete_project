# Queue workers: Excel downloads/uploads and push notifications

Nothing heavy runs inside a web request any more. The request records what was asked for, answers at once, and a
**queue worker** (a long-running `php artisan queue:work` process kept alive by Supervisor) does the work.

| What | Runs as | Queue | Where you see it |
|---|---|---|---|
| Every Excel **download** (employees, grievances, notices/tips/trainings/quizzes/surveys lists, attendees, survey report, platform users) | `RunExportTask` | `files` (connection `files`) | Progress panel, bottom right of every dashboard page |
| Every Excel **upload** (import employees, delete employees from a file) | `RunImportTask` | `files` (connection `files`) | The same panel; problems in the file are listed from it |
| **Push notification** when a notice, tip, training, quiz or survey is published | `SendContentPush` → one Firebase call per **topic**, plus `SendPushChunk` (500 devices each) only for phones not subscribed to topics yet (see [PUSH-TOPICS.md](PUSH-TOPICS.md)) | `push` | Table `push_deliveries` (recipients, sent, failed, cleared tokens, `status`, `topics`) |
| Push when an admin replies to a grievance | `SendChatPush` | `push` | Log |

If **no worker is running**, publishing and saving still work, but downloads sit at "Waiting for a free worker…" and
pushes are not sent until a worker starts (they are not lost: they wait in the `jobs` table).

---

## 1. What to change on the server (one time)

### 1.1 Requirements

* PHP 8.2+ with `zip`, `gd`, `mbstring`, `xml`, `curl`, `fileinfo`, `pdo_mysql` (needed by the Excel library and the
  photo thumbnails) for **both** php-fpm and php-cli.
* **Supervisor** (`sudo apt install supervisor`).
* Uploads: the biggest accepted file is 10 MB (`TASKS_IMPORT_MAX_KB`). Make sure `upload_max_filesize` and
  `post_max_size` are at least `12M` in php.ini, and nginx has `client_max_body_size 12m;`.
* Requests are now instant, so you do **not** need long `fastcgi_read_timeout` / `max_execution_time` for Excel any
  more. You can undo any such increase you made earlier.

### 1.2 `.env` of the dashboard (production values)

```dotenv
QUEUE_CONNECTION=database          # the "push" queue uses this (Redis also works, see section 5)
TASKS_QUEUE_CONNECTION=files       # Excel jobs use the long-running connection defined in config/queue.php
FILES_QUEUE_RETRY_AFTER=3600       # must stay larger than TASKS_TIMEOUT
TASKS_TIMEOUT=1800                 # seconds one Excel file may take before it is stopped
TASKS_MEMORY=1024M                 # memory the Excel job asks php-cli for
TASKS_DISK=local                   # a disk the web server AND the workers can read (see 1.4)

# Where the API serves its uploaded images (grievance photos). Needed when the API is on another server.
API_IMAGES_URL=https://api.your-domain.com/images
```

Optional limits (defaults in `config/tasks.php`): `TASKS_EXPORT_MAX_ROWS=50000`, `TASKS_IMPORT_MAX_ROWS=50000`,
`TASKS_EXPORT_PHOTOS=300`, `TASKS_MAX_ACTIVE_PER_USER=5`, `TASKS_RETENTION_HOURS=24`.

### 1.3 Deploy steps

```bash
cd /var/www/respect-dashboard
git pull
composer install --no-dev --optimize-autoloader
pnpm install --frozen-lockfile && pnpm build        # the progress panel is a new script
php artisan migrate --force                         # adds background_tasks, push_deliveries columns, worker default
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

`storage/` and `bootstrap/cache/` must be writable by the user that runs the workers (`www-data` below), because the
generated Excel files are written to `storage/app/private/tasks/`.

### 1.4 Several servers?

If the web server and the workers are on **different machines**, they must share the folder the files go through: set
`TASKS_DISK` to a shared disk (an S3 disk in `config/filesystems.php`, or an NFS mount used as the `local` root).
One server running both: leave `local`.

### 1.5 The scheduler (one cron line)

Finished files are deleted after 24 hours and a task whose worker died is marked failed, by `tasks:prune`, which runs
hourly through Laravel's scheduler. The same scheduler runs `push:sync-topics` every minute, which subscribes phones to
their Firebase topics (see [PUSH-TOPICS.md](PUSH-TOPICS.md)); without it pushes still work, only slower for big audiences:

```cron
* * * * * www-data cd /var/www/respect-dashboard && php artisan schedule:run >> /dev/null 2>&1
```

---

## 2. Run the workers with Supervisor

1. Copy `deploy/supervisor/respect-workers.conf` to `/etc/supervisor/conf.d/respect-workers.conf`.
2. Change the three things that depend on your server: the path `/var/www/respect-dashboard` (everywhere), the
   `user=www-data`, and `numprocs` if you want more or fewer workers.
3. Load it:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl status
```

You should see six running processes:

```
respect:respect-files_00    RUNNING
respect:respect-files_01    RUNNING
respect:respect-push_00     RUNNING
respect:respect-push_01     RUNNING
respect:respect-push_02     RUNNING
respect:respect-push_03     RUNNING
```

Day to day:

```bash
sudo supervisorctl status                    # are they alive?
sudo supervisorctl restart respect:*         # after changing .env
php artisan queue:restart                    # after every deploy: workers finish their job, then restart themselves
tail -f storage/logs/worker-files.log storage/logs/worker-push.log storage/logs/laravel.log
php artisan queue:failed                     # jobs that failed (a failed file also shows its reason in the panel)
```

**After every deploy run `php artisan queue:restart`.** Workers keep the old code in memory until they restart.

### Why two programs

| | `respect-push` | `respect-files` |
|---|---|---|
| Jobs | milliseconds to seconds | up to 30 minutes, hundreds of MB |
| Connection / queue | `database` / `push,default` | `files` / `files` |
| `retry_after` | 90 s (a lost push is retried soon) | 3600 s (a long file is never handed to a second worker) |
| Processes | 4 | 2 |

---

## 3. Check that it all works

1. **Worker alive:** `sudo supervisorctl status` shows six `RUNNING` lines.
2. **Download:** on the Employees page press *Download All Employees*. The button answers immediately and a card
   appears at the bottom right: *Waiting for a free worker…* → a moving bar with *Writing rows: 1,200 of 20,000* →
   a green **Download** button.
3. **Upload:** import the sample file on the Employees page. The card shows *Checking rows* then *Saving
   employees*; a file with mistakes ends red with *View N problem rows* and nothing is imported.
4. **Push:** publish a notice, then
   `mysql> SELECT id, screen, status, recipients, sent, failed, pruned, chunks_done, chunks_total FROM push_deliveries ORDER BY id DESC LIMIT 5;`
   `status` is `sending` while chunks are going out and `completed` when every device is accounted for
   (`sent + failed = recipients`).
5. Nothing happens? `sudo supervisorctl status`, then `tail storage/logs/worker-*.log storage/logs/laravel.log`.

## 4. Sizing

| Load | Time (measured on a laptop) | Memory |
|---|---|---|
| Export 20,000 rows × 10 columns | ~25 s | ~220 MB |
| Export 50,000 rows (the limit) | ~1 min | ~550 MB |
| Import 20,000 employees (check + save) | about 40 s end to end (measured: 20,000 rows, worker capped at 300 MB) | < 300 MB |
| Push to 20,000 devices | 40 chunk jobs; with 4 workers a few seconds | small |

* Slow downloads while others wait → raise `numprocs` of `respect-files` (each needs up to ~1 GB RAM free).
* Pushes slow for a very large audience → raise `numprocs` of `respect-push`; the chunks are independent, so it
  scales linearly until Firebase's own limits.
* A download over the row limit is refused with a message asking for narrower filters; an upload over the limit is
  rejected with a message to split the file.

## 5. Optional: Redis instead of the database queue

The `jobs` table is fine for this load. For many thousands of pushes per minute use Redis: set
`QUEUE_CONNECTION=redis` (push queue), add a second Redis connection to `config/queue.php` named like `files` with
`'retry_after' => 3600`, and point `TASKS_QUEUE_CONNECTION` at it. Change `queue:work database` /
`queue:work files` in the Supervisor file to your connection names. Nothing else changes.

## 6. Local development

Use one worker for everything. In `.env`:

```dotenv
QUEUE_CONNECTION=database
TASKS_QUEUE_CONNECTION=database
DB_QUEUE_RETRY_AFTER=1900
```

and keep one terminal running:

```powershell
php artisan queue:work --queue=files,push,default --timeout=1800
```

(`php artisan queue:listen` reloads code on every job, handy while editing jobs.)
