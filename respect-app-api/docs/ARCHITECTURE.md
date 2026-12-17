# Respect API – architecture, scaling and operations

Laravel 11 / PHP 8.2 JSON API for the Respect worker mobile app. It shares **one MySQL/MariaDB database with the
admin dashboard** (`respect-dashboard`), which writes all content (notices, tips, trainings, surveys, happiness
surveys, factories, users) directly into the tables. The API only *reads* content and *writes* worker-generated data
(responses, tickets, chat messages, seen markers, badges, profile).

```
 Mobile app ──HTTPS──► load balancer ──► nginx ──► php-fpm (N stateless containers)
                                                        │         │
                                       Redis (cache, rate limits, queue)    MariaDB primary ─► read replicas
 Dashboard ──────────────────────────────────────────────────────────────────────┘ (writes content + sends push)
```

## Layers (one responsibility each)

| Layer | Where | Rule |
|---|---|---|
| Routing | `routes/api.php`, `routes/v1/*.php`, `routes/legacy.php` | one file per feature area; versioned under `/api/v1` |
| HTTP | `app/Http/Controllers/Api/V1` | thin: authorise, call a service, return a Resource |
| Input | `app/Http/Requests/Api` | every field validated (types, lengths, enums, uploads) |
| Logic | `app/Services/*` | business rules; no HTTP objects; unit-testable |
| Output | `app/Http/Resources` | the only place JSON shapes (snake_case) are defined |
| Data | `app/Models` | real table names, explicit fillable, the `VisibleToUser` scope |
| Errors | `bootstrap/app.php`, `App\Exceptions\ApiException` | one envelope `{message, code, errors?, request_id}` |
| Cross-cutting | `app/Http/Middleware`, `app/Support` | request id, JSON-only, idempotency, pagination, images, timezones |

## Key decisions

**Identity from the token, never the body.** The old API trusted `user_id` / `factory_id` sent by the client, so
any caller could read or change anyone's data. v1 derives user, factory and department from the Sanctum token;
things that belong to someone else are `404`.

**Visibility is decided in SQL.** A notice/tip/training/survey is visible when its publish date has passed *in the
user's factory timezone* and it is for all factories or for the user's factory **and** department. The old app
downloaded every row and filtered on the phone. `VisibleToUser` normalises the dashboard's free-text department
lists (`"HR,   Production"`) with `REGEXP_REPLACE`.

**Cursor pagination everywhere.** Stable `(date|id) desc` order, constant cost per page, no `OFFSET` scans,
no "page 2 changed while I was reading page 1" drift. Page size is capped (50).

**Flags without N+1.** `seen` / `answered` for a page of items is one extra query per page, overlaid after the
cache (see below). Lazy loading is *disabled* outside production, so an accidental N+1 fails the tests.

**Two-level caching, correct by construction.** Public pages (identical for everyone in a factory + department) are
cached for `CONTENT_CACHE_TTL` seconds; per-user data is never cached. The dashboard writes straight to the
database, so invalidation is time-based (default 60 s – content appears within a minute). A cache outage is
caught and the request falls through to the database.

**Server-side scoring.** Quiz answers are scored on the server; the correct answers are never sent to clients
(the old API shipped them, and the app trusted its own arithmetic). Only a perfect attempt is recorded, as the
single score row the dashboard reports already read.

**Safe retries (idempotency).** Create-style POSTs accept `Idempotency-Key`; a retry after a dropped connection
returns the original response instead of a duplicate ticket/answer. Writes that must be unique are also enforced
by unique indexes (`notification_queues_unique`, `notification_counts_user_unique`) so concurrent requests cannot
create duplicates.

**Auth.** Opaque Sanctum tokens that expire (`SANCTUM_EXPIRATION`, default 60 days), rotate through
`/auth/refresh`, are limited to 5 devices per user, are revoked on logout / password change, and are pruned daily.
Login is throttled per identifier + IP and is timing-equalised. Suspended factories cannot sign in. The device push
token is moved to the latest account on that device so a signed-out user stops receiving pushes.

**Backward compatibility.** `/api/*` (pre-v1) still works for installed app versions: same JSON, but
unauthenticated by design, so it is rate-limited per IP, validated, capped, marked `Deprecation`/`Sunset`, and
**switchable off** with `LEGACY_API_ENABLED=false`. Plan: ship the v1 app → force-upgrade old versions →
disable the flag → delete `routes/legacy.php` and `app/Http/Controllers/Legacy`.

**Shared-database discipline.** The dashboard (`../respect-dashboard`) owns the schema: all migrations and seeders live
there, including the Laravel infrastructure tables the API needs (Sanctum tokens, cache, queue). This repo deliberately
contains no migrations, seeders or schema dumps, so the two projects can never drift apart.

## Scaling and availability

| Concern | How it is handled |
|---|---|
| Horizontal scale | API is **stateless** (no sessions, no local files except uploaded images on a shared volume). Run any number of containers behind a load balancer: `docker compose -f deploy/docker-compose.yml up --scale app=3`. |
| Shared state | Redis for cache, rate limiter and queue (`CACHE_STORE=redis`); all instances see the same limits/cache. |
| Database | Composite indexes for every hot path; `DB_READ_HOST` enables read replicas (reads → replicas, a request that wrote reads from the primary). |
| Failure isolation | Cache failures degrade to DB reads; idempotency falls through if the cache is down; health endpoints separate *liveness* (`/up`) from *readiness* (`/api/v1/health` checks DB + cache). |
| Throughput | OPcache with `validate_timestamps=0`, optimised/classmap-authoritative autoloader, config/route/event caches built at container start, nginx serves images and gzips JSON. |
| Back-pressure | Per-user rate limits (120/min, uploads 10/min, login 10/min per identifier+IP); `429` + `Retry-After`. |
| Observability | `X-Request-Id` on every response, included in every log line and error body; JSON logs to stderr (`LOG_CHANNEL=json`). |
| Graceful growth | Octane/FrankenPHP can be adopted later: no static state, no per-request globals. |

Capacity levers, in the order to pull them: raise `CONTENT_CACHE_TTL` → add `app` replicas → add DB read
replicas (`DB_READ_HOST`) → add a CDN in front of `/images`.

## Operating it

```bash
# first deploy / each release (one-off, from any app container)
php artisan migrate --force            # additive indexes only; safe to re-run
# health
curl -f https://api.example.com/up                 # liveness (cheap)
curl -f https://api.example.com/api/v1/health      # readiness (DB + cache) – use for the load balancer
# retire old app versions
LEGACY_API_ENABLED=false
```

Environment reference: `.env.example`. Never commit `.env`, SQL dumps or Firebase keys.

## Testing

`php vendor/bin/phpunit` runs feature tests against a real MariaDB database (`respect_test`) that was migrated (not
seeded) by the dashboard's `php artisan migrate:fresh`, so tests run on the *real* schema, foreign keys included. Each
test runs inside a transaction that is rolled back. Tests cover auth, visibility, ownership, validation, concurrency
guards, query-count (N+1) guards, idempotency and the legacy contract.

```bash
mysql -uroot -e "CREATE DATABASE respect_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php vendor/bin/phpunit
```

## Known limits / next steps

* The dashboard sends push notifications to `users.remember_token` (a single device per user). A `devices` table
  (multi-device, per-platform) needs a coordinated dashboard change.
* Content invalidation is time-based. If the dashboard is later changed to emit an event/`touch` a version key on
  publish, pages can be cached for much longer.
* `tickets.topic` and `users.department` are free text in the shared schema; v1 validates *new* tickets against a
  fixed list but must tolerate old values on read.
