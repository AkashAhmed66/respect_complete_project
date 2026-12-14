# Respect – worker app

React Native (0.84, React 19, TypeScript) app for factory employees: notices, tips, trainings, quiz and
satisfaction surveys, grievance tickets with admin chat, profile, and 8 languages. It talks to the Laravel API in
`../respect-app-api`; content is published from the admin portal in `../workerappdashboard`.

## Run it

```powershell
# API + database must be running (see ../CREDENTIALS.md)
cd C:\projects\test\worker\respect        # use an upper-case C:\ path, or Metro cannot index files
npm install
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

The API address is chosen in `src/config/env.ts`: in development the Android emulator reaches the host machine at
`10.0.2.2:8000`; release builds use the hosted API.

## Architecture

```
src/
  config/        env.ts                 API v1 base URL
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
* Create `android/keystore.properties` (git-ignored) for release signing – without it release builds fall back to the
  debug key and must not be published.
* The Android `applicationId` is still `com.newproject`; change it only together with the Firebase registration and
  Play Store listing.
