# Respect – worker app

React Native (0.84, React 19, TypeScript) app for factory employees: notices, tips, trainings, quiz and
satisfaction surveys, grievance tickets with admin chat, profile, and 8 languages. It talks to the Laravel API in
`../respect-app-api`; content is published from the admin portal in `../respect-dashboard`.

## Run it

```powershell
# API + database must be running (see ../CREDENTIALS.md)
cd C:\projects\test\worker\respect        # use an upper-case C:\ path, or Metro cannot index files
npm install
copy .env.example .env                    # app settings (API address, timeout)
npx react-native start                    # Metro
adb reverse tcp:8081 tcp:8081             # emulator/device -> Metro
npx react-native run-android              # first build, or after native changes
```

| Command | Purpose |
|---|---|
| `npm test` | Jest unit tests (logic, API contracts, storage, hooks) |
| `npx tsc --noEmit` | Type-check (must stay at 0 errors) |
| `npm run lint` | ESLint + Prettier (must stay clean) |
| `node scripts/merge-translations.js` | Merge `src/i18n/pending/*.json` into the locale files |

## Settings (`.env`)

The API address and request timeout come from `.env` (git-ignored). `.env.example` lists every setting with an
explanation:

| Setting | Purpose |
|---|---|
| `DEV_API_URL_ANDROID` / `DEV_API_URL_IOS` | API in debug builds on the emulator (`http://10.0.2.2:8000`) / simulator (`http://localhost:8000`) |
| `DEV_API_URL_OVERRIDE` | One API address for both platforms in debug builds, e.g. a physical phone using your PC's LAN IP |
| `PROD_API_URL` | API in release builds (https) |
| `DEV_IMAGES_URL` / `PROD_IMAGES_URL` | Where images named in push notifications are loaded from; default `<API address>/images` |
| `API_TIMEOUT_MS` | Request timeout in milliseconds (default 20000) |

How it works:

* `react-native-dotenv` (`babel.config.js`) inlines the values when the JavaScript bundle is built. **After editing
  `.env`, restart Metro with `npx react-native start --reset-cache`.**
* Only `src/config/env.ts` imports `@env` (typed in `src/types/env.d.ts`). `src/config/resolveEnv.ts` checks the
  values: addresses are trimmed, a trailing `/` or `/api/v1` is removed, and a missing or malformed value falls back
  to the default, with a warning in debug builds.
* The values end up inside the app, where anyone can read them. Never put passwords, keys or tokens in `.env`.
* Jest reads `.env.example`, so tests do not depend on a developer's local settings.
* To add a setting: add it to `.env.example` (and your `.env`), declare it in `src/types/env.d.ts`, and read it in
  `src/config/resolveEnv.ts` / `env.ts`.

## Architecture

```
src/
  config/        env.ts + resolveEnv.ts  API v1 base URL, image base URL, timeout (from .env)
  api/           client.ts              the ONE axios instance (auth header, timeout, error mapping)
                 dto.ts (snake_case wire types) + mappers.ts (the ONE DTO -> model conversion)
                 errors.ts, idempotency.ts, refreshGate.ts
                 auth|me|content|surveys|tickets|badges|seen.ts   typed endpoint functions
  types/         models.ts              camelCase domain types (User, Notice, Survey, Ticket, …)
  storage/       session.ts             token in Keychain/Keystore, profile + token expiry in AsyncStorage
                 sessionExpiry.ts       keep / refresh / expired decision
                 preferences.ts         language, remembered accounts (never passwords)
  context/       AuthContext            signIn / signOut / updateUser, session restore + token refresh
                 NotificationCountsContext   tab badges
  services/      push.ts, pushEvents.ts, PushProvider   single Firebase subscription -> event hub -> deep links
  hooks/         useFeed                cursor paging + refresh/retry + push refresh (server filters/sorts)
                 usePushRefresh
  navigation/    RootNavigator          signed-out -> AuthStack, signed-in -> MainTabs (typed param lists)
  components/    ui/                    ScreenBackground, FeedList, FeedCard, loading/empty/error views
                 auth|content|home|profile|survey|ticket/   feature components
  screens/       thin route screens
  i18n/          languages.ts, locales/*.json   ISO codes, RTL (Urdu), legacy-code migration
  theme/         colors, spacing, radius, font sizes
  utils/         dates, YouTube ids
```

Rules the code follows:

* Screens never call `axios`, `AsyncStorage`, Keychain or Firebase directly – they use `src/api`, `src/storage`,
  contexts and hooks.
* Lists are built from `useFeed` + `FeedList` + `FeedCard`; there is one detail layout (`ContentDetail`).
* Every user-visible string goes through `t()`; new strings are added with all 8 translations.
* Route names are stable because the server's push payload targets them (`ViewNoticeScreen`, `survey`, …).
* Push: one Firebase subscription (`PushProvider`); screens refresh through `usePushRefresh`.

## Server contract (API v1)

The authoritative contract is `../respect-app-api/docs/API.md`. Points the app relies on:

* Everything goes to `/api/v1` with `Authorization: Bearer <token>`; a 401 signs the user out. The token's
  `expires_at` is stored; at start-up a token that expires in < 14 days is rotated with `POST /auth/refresh`.
* The API is snake_case; `src/api/mappers.ts` is the only place that converts to the app's camelCase models.
* Lists are filtered, sorted (newest first) and cursor-paginated by the server and carry `seen` / `answered`.
* Quizzes are scored on the server (`POST /surveys/{id}/attempts`); correct answers are never sent to the app.
* Errors carry a stable `code` (`ApiError.code`): `invalid_credentials`, `factory_suspended`, `already_submitted`,
  `survey_ended`, `ticket_closed`, `rate_limited`, ...
* Creating tickets/messages and submitting quizzes/surveys send an `Idempotency-Key` (`api/idempotency.ts`).
* The dashboard's push payload still carries the legacy item JSON; `mapLegacyPushItem` normalises it.

## Release checklist

* Replace the placeholder `android/app/google-services.json` with the real file from the Firebase console.
* Check `PROD_API_URL` (and `PROD_IMAGES_URL`) in `.env` on the machine that builds the release.
* Copy `android/keystore.properties.example` to `android/keystore.properties` (git-ignored) and fill it in for release
  signing. Without it release builds fall back to the debug key and must not be published.
* The Android `applicationId` is `com.respect.workerapp`, the published Play Store package; never change it. The Kotlin
  `namespace` (source package) is still `com.newproject`, which does not affect the installed app.
