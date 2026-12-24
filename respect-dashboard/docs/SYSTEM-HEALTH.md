# System health page

**Sidebar → System Health** (`/system-health`). Who sees it is set per role on the **Roles** page, card
**System health**:

| Permission | Allows |
|---|---|
| `system.monitor` View the System Health page | Opening the page: usage, services, charts, errors (with details) and failed jobs |
| `system.manage` Resolve errors, retry or delete failed jobs | The action buttons (mark resolved, reopen, retry, delete). Without it they are hidden and the server refuses them |

Super Admin always has both. Any other role, built-in or custom, gets them by ticking the boxes. Note that the page
shows the whole server and every factory's errors, so give it to people who look after the platform.

| Section | What it shows | Where it comes from |
|---|---|---|
| Status banner | One verdict (working / things to look at / something is down) and the list of problems | Everything below |
| Processor, memory, disk, load, uptime | Live usage with amber/red thresholds and the last hour as a trend line | Linux: `/proc` (no extra software). Windows (development): PowerShell, cached 30 s |
| Services | Database, cache, app API, push queue, Excel queue, scheduler, Firebase, storage folders, SSL certificate. Each is actually tested | `App\Services\Monitoring\ServiceChecks` |
| Resource usage, queue and database charts | 1 h / 24 h / 7 d / 30 d | Table `server_metrics`, one row per minute |
| Errors | Errors from the dashboard **and** the app API, grouped by kind with a count. View details and stack trace, mark resolved, reopen | Table `error_events`, filled by `ErrorRecorder` in both apps |
| Failed background jobs | Excel files and pushes that failed. Retry or delete | Laravel's `failed_jobs` |
| Specification, configuration, database | The machine and its software, risky settings in plain words, database size and largest tables | Read when the page opens |

The page refreshes itself every 15 seconds while it is open and visible ("Live updates" pauses it).

## What the server needs

Nothing new beyond what [QUEUE-WORKERS.md](QUEUE-WORKERS.md) already asks for:

* **The scheduler cron line** (`* * * * * php artisan schedule:run`). It runs `monitor:sample` every minute, which
  records the usage sample and sends one tiny check job to each queue. Without it the charts stay empty and the
  page reports the scheduler as stopped.
* **The queue workers.** A worker taking the check job is how the page knows the workers are alive. A check job that
  waits more than 3 minutes turns the queue red ("No worker has taken a job for …"). If every worker is busy on a
  long Excel job, the queue is shown amber ("Busy") instead.
* **Run the migrations** (`php artisan migrate --force`): they add `server_metrics`, `monitor_heartbeats`,
  `error_events` and the `system.monitor` permission.

Optional settings are listed in `.env.example` under "System health page". Set `MONITOR_API_HEALTH_URL` if the API's
address cannot be worked out from `API_IMAGES_URL`; without either, the App API check shows "Not set up".

## Several servers

Each server that runs the dashboard's scheduler records its own samples (column `host`, name from `MONITOR_HOST`).
The page shows the server it is served from. Errors from every server and from the API land in the same list.

## Housekeeping

`monitor:sample` removes samples older than 30 days and errors not seen for 90 days once an hour
(`php artisan monitor:sample --prune` does it now). At one row a minute, 30 days is about 43,000 small rows.
Recording an error never breaks the request that hit it: if the database itself is down, errors still go to the log
file as before.
