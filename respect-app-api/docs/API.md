# Respect API v1 – contract

Base URL: `/api/v1`. JSON in, JSON out. Send `Accept: application/json` always.
Auth: `Authorization: Bearer <token>` on every endpoint except `POST /auth/login` and `GET /health`.
Field names are **snake_case**. Timestamps are ISO-8601 with a UTC offset
(e.g. `2026-09-24T17:31:44+06:00`). Every response carries `X-Request-Id`.

The caller's identity, factory and department always come from the token – **never send `user_id` /
`factory_id`**. A request can only ever read or change the caller's own data.

## Conventions

### Response envelope
A single resource is returned as `{ "data": { … } }` (e.g. `GET /me`, `GET /notices/{id}`, `POST /tickets`, `POST /me/photo`); lists as `{ "data": [ … ], "meta": { … } }`.
The exceptions are the token endpoints (`/auth/login`, `/auth/refresh`) and `POST /surveys/{id}/attempts`, which return their documented object directly.

### Errors
Every non-2xx response has this shape:
```json
{ "message": "Human readable summary", "code": "validation_failed", "errors": { "title": ["The title field is required."] }, "request_id": "9f2c…" }
```
`errors` only for `422`. `code` is stable and machine readable:

| HTTP | code | meaning |
|---|---|---|
| 401 | `unauthenticated` | missing / expired / revoked token (client must sign out) |
| 401 | `invalid_credentials` | wrong identifier/password (login only) |
| 403 | `forbidden` | authenticated but not allowed (e.g. suspended factory → `factory_suspended`) |
| 404 | `not_found` | missing **or not visible to this user** |
| 409 | `conflict` | e.g. `already_submitted`, `ticket_closed`, `idempotency_in_progress` |
| 413/422 | `validation_failed` | invalid input (incl. file too large / wrong type) |
| 429 | `rate_limited` | `Retry-After` header set |
| 5xx | `server_error` | never leaks internals |

### Pagination (cursor)
List endpoints accept `?per_page=` (default 20, max 50) and `?cursor=`. Response:
```json
{ "data": [ … ], "meta": { "per_page": 20, "has_more": true, "next_cursor": "eyJ…" } }
```
Pass `meta.next_cursor` as `cursor` for the next page; stop when `has_more` is false. Order is newest first.

### Idempotency
`POST /tickets`, `POST /tickets/{id}/messages`, `POST /surveys/{id}/attempts`,
`POST /happiness-surveys/{id}/responses` accept an `Idempotency-Key` header (any unique string, e.g. a UUID,
generated once per user action and reused on retries). A repeated key (per user, within 24 h) returns the original
response instead of creating a duplicate. A concurrent duplicate gets `409 idempotency_in_progress`.

### Rate limits
Login: 10/min per identifier+IP. Authenticated API: 120/min per user. Uploads (`POST /tickets` with image,
`POST /me/photo`): 10/min per user.

## Auth

### `POST /auth/login`
```json
{ "identifier": "worker@respect.test | 01700000003", "password": "…", "device": { "fcm_token": "…|null", "platform": "android|ios" } }
```
`200` → `{ "token": "1|abc…", "token_type": "Bearer", "expires_at": "2027-02-12T10:00:00+00:00", "user": User }`.
`401 invalid_credentials`, `403 factory_suspended`, `422`, `429`.

### `POST /auth/refresh`  (auth)
Rotates the token: `200` → same shape as login (old token revoked). Call when `expires_at` is < 14 days away.

### `POST /auth/logout`  (auth)  → `204`
Revokes the current token and clears this user's push token.

## Me

`GET /me` → `User`.

`PUT /me/password` `{ "current_password", "password", "password_confirmation" }` → `204`
(`422` wrong current password / weak password – min 8 chars; all other tokens of the user are revoked).

`POST /me/photo` multipart `image` (jpg/png/webp, ≤ 5 MB) → `200` `User`.

`PUT /me/device` `{ "fcm_token": "…" }` → `204` (push token refreshed; `null` clears it).

`GET /me/badges` → `{ "data": { "notice": 0, "tips": 0, "quiz": 0, "survey": 0, "ticket": 0, "training": 0, "more": 0 } }`

`POST /me/badges/{counter}/reset` where counter ∈ `notice|tips|quiz|survey|ticket|training|more` → `204`
(also adjusts `more` like the legacy endpoint did).

### User
```json
{ "id": 1, "name": "…", "email": "…|null", "phone": "…|null", "country_code": "…|null",
  "image_url": "https://…|null", "role_id": 3, "factory_id": 33, "factory_name": "…|null",
  "department": "…|null", "section": "…|null", "company_id": "…|null", "designation": "…|null", "gender": "…|null" }
```

## Content (read-only, always filtered for the caller)

A piece of content is visible when **its publish date has passed** (in the caller's factory timezone) **and** it is
for all factories (`factory_id = 0`) or for the caller's factory **and** targets the caller's department.
Invisible content is `404`. All images are absolute URLs.

| Method & path | Notes |
|---|---|
| `GET /notices` | `Notice[]`, paginated |
| `GET /tips` | `Tip[]`, paginated; `?category_id=` filter |
| `GET /trainings` | `Training[]`, paginated |
| `GET /surveys` | `SurveySummary[]`, paginated; ended surveys hidden unless `?include_ended=1` |
| `GET /happiness-surveys` | `HappinessSummary[]`, paginated; ended hidden unless `?include_ended=1` |
| `GET /notices/{id}` `GET /tips/{id}` `GET /trainings/{id}` | one item |
| `GET /surveys/{id}` | `SurveyDetail` (questions **without** the correct answer) |
| `GET /happiness-surveys/{id}` | `HappinessDetail` |
| `POST /notices/{id}/seen` `POST /tips/{id}/seen` `POST /trainings/{id}/seen` | mark opened → `204`, idempotent |

```jsonc
// Notice
{ "id": 364, "title": "…", "description": "…", "description_html": "<p>…</p>|null", "published_at": "…", "image_url": "https://…|null",
  "author": "…|null", "departments": ["HR","Production"], "factory_id": 33, "seen": false }
// from_super_admin (Notice, Tip, Training, SurveySummary, HappinessSummary, Ticket): true when the Super Admin posted or opened it.
// Content a super admin sent to chosen factories is returned like any other item to the workers it targets (their factory, and a
// listed department or all of the factory); nobody else sees it.
// description_html / details_html use a small fixed set of tags: p, h2, h3, blockquote (data-indent, style="text-align"), ul/ol/li
//   (ul[data-check] with li[data-done] is a checklist), div[data-callout=info|tip|warning|danger], hr, div[data-youtube=<11 chars>],
//   img[src,data-file,alt] (src is absolute), table/tr/th/td, and inline strong, em, u, s, sub, sup, a[href][data-button],
//   span[style=color|background-color|font-size:small|large|huge]. Only these are ever sent.
// Tip      = Notice + { "category": { "id": 1, "name": "Financial Literacy" }|null, "link": "…|null", "survey_id": null }
// Training = Notice + { "link": "…|null", "survey_id": null }
// SurveySummary
{ "id": 12, "title": "…", "published_at": "…", "ends_at": "…|null", "image_url": "…|null", "author": "…|null",
  "question_count": 5, "answered": false }
// SurveyDetail = SurveySummary + { "questions": [ { "id": 11, "text": "…", "options": [ { "value": 1, "label": "…" }, … ] } ] }
// HappinessSummary = { "id", "title", "published_at", "ends_at", "image_url", "question_count", "answered" }
// HappinessDetail  = HappinessSummary + { "questions": [ { "id", "text", "options": [ { "value": 1..10, "label": "…" } ] } ] }
//   2 to 10 options per question, in order; a value may be skipped when the dashboard left that option empty.
```

> Quizzes and satisfaction surveys that an admin has not published yet (drafts in the dashboard) are not listed, cannot
> be opened and cannot be answered: they answer `404` like any other item the caller cannot see.

### Surveys (quiz)
`POST /surveys/{id}/attempts`
```json
{ "answers": [ { "question_id": 11, "option": 2 }, … ] }      // every question must be answered
```
`200` →
```json
{ "score_percent": 80, "passed": false, "recorded": false,
  "results": [ { "question_id": 11, "correct": true }, … ] }
```
Scoring is server side. Only a perfect attempt (`passed: true`) is recorded – as ONE `survey_responses` row (`user_id`, `factory_id`,
`survey_id`, `question_id` NULL, `answer` = number of correct answers, which is what the dashboard reports read) – wrong attempts may be repeated freely and are not stored. `409 already_submitted` if the user has
already recorded a perfect attempt; `409 survey_ended`; `404` if invisible; `422` incomplete/invalid answers.
The correct answers are never returned.

### Happiness surveys
`POST /happiness-surveys/{id}/responses` `{ "answers": [ { "question_id": 14, "option": 3 }, … ] }` → `201`
(`409 already_submitted`, `409 survey_ended`, `422`). One response per question is stored.

## Tickets (grievances)

`GET /tickets` – the caller's tickets, newest first, paginated → `Ticket[]`.

`POST /tickets` multipart or JSON:
`topic` (one of `ChildLabor, ForcedLabor, HarassmentAbuse, Discrimination, WorkingHours, WagesBenefits, HealthSafety,
Food, Dormitory, Environment, Others`), `title` (≤ 200), `details` (≤ 4000), `anonymous` (bool, default false),
optional `image` (jpg/png/webp, ≤ 5 MB) → `201` `Ticket`. The server assigns the number (`RES-000263`), status `open`,
and posts the standard first admin reply.

`GET /tickets/{id}` → `Ticket` (404 unless it is the caller's ticket).

`GET /tickets/{id}/messages?after_id=` – oldest first; `after_id` returns only newer messages (cheap polling);
paginated like other lists when `after_id` is absent.

`POST /tickets/{id}/messages` `{ "body": "…" }` (≤ 1000 – the shared column is VARCHAR(1000)) → `201` `Message`; `409 ticket_closed`.

```jsonc
// Ticket
{ "id": 263, "number": "RES-000263", "topic": "WorkingHours", "title": "…", "details": "…", "details_html": "<p>…</p>|null", "status": "open",
  "anonymous": false, "image_url": "…|null", "created_at": "…", "last_message_at": "…|null" }
// Message
{ "id": 507, "ticket_id": 263, "sender": "admin|user", "body": "…|null", "is_deleted": false,
  "edited_at": "…|null", "reply_to_id": null, "created_at": "…" }
```
A deleted message has `body: null`, `is_deleted: true`.

## Health
`GET /health` (public) → `200 {"status":"ok","checks":{"database":"ok","cache":"ok"}}` or `503` with the failing check.
`GET /up` is Laravel's cheap liveness probe.

## Legacy (deprecated)
The pre-v1 routes still exist for app versions already installed (`LEGACY_API_ENABLED=true`), return the same JSON
as before, and carry `Deprecation` / `Sunset` headers. They are unauthenticated by design and **must be disabled**
once old app versions are retired. See `docs/ARCHITECTURE.md`.
