# Saved copies and live updates

Notices, tips, trainings, quizzes, surveys and grievances open at once from a saved copy, then refresh behind it.

## How it works

- `src/cache/contentCache.ts` keeps the latest first page of each list in memory (read at once, so there is no
  loading flash) and on the device (AsyncStorage, so it survives closing the app). It is kept **per signed-in
  person** and wiped on sign-out. A copy older than 14 days is dropped.
- `fetchList` (`api/content.ts`) and `fetchTickets` save every first page they fetch, whoever asked (a list
  screen, Home or a push), and share one request when several ask at once.
- `useFeed({ cacheKey })` starts from the saved copy, fetches a fresh one, and replaces it. A failed fetch never
  replaces what is on screen: it sets `offline`, and the list shows "Showing saved content". The error screen is
  only for when there is nothing saved.
- Home reads the same copies (`useHomeData`), and the badge counts are saved too.
- Quiz and survey details (`surveysApi.fetchSurvey`, `fetchHappinessSurvey`) are fetched first and fall back to the
  last copy only when the phone cannot reach the server.

## Live updates (Firebase)

`PushProvider` owns the one Firebase subscription. A push (or coming back to the app) is announced on the push
hub, and:

- a list that is on screen refreshes itself (`useFeed`), again until the pushed item shows up;
- `services/contentSync.ts` refreshes the saved copy of the list the push is about even when that list is not
  open, so it is already current the next time it opens. Coming back to the app refreshes all of them;
- badges refresh (`NotificationCountsContext`).

Marking an item seen updates the saved copy too.

## Adding a list

Give its fetcher a `pageKey(path)`, pass `cacheKey` to `useFeed`, and add its push screen name to
`LIST_FOR_SCREEN` in `contentSync.ts`.

## Keeping requests down

This app is used by many people on mobile data, so each screen asks the server only when it has to.

- **Badges** (`NotificationCountsContext`): `flush` sends nothing when the badge is already 0, sends one reset when
  the tab and the screen both ask, and uses the counts the server answers with (`POST /me/badges/{counter}/reset`
  returns them), so there is no second request. Badge reads made within two seconds of each other are one request;
  `refresh({ maxAgeMs })` skips a read that is not needed yet.
- **Read / unread**: opening an item that was already read sends nothing (`useMarkSeenOnOpen(type, id, seen)`).
- **Lists** (`useFeed`): a saved copy younger than 30 seconds is shown without a request, on open and on return to
  the screen. Pull to refresh and Retry always go to the server. A first page fetched in the last 3 seconds is reused.
- **Pushes and returning to the app** (`services/contentSync`): the one place that reacts. It fetches each list's first
  page once; every screen that shows it, and Home, picks up the saved copy (`subscribe`). It refreshes only lists the
  person has opened whose copy is more than a minute old.
- **Home** (`useHomeData`): fetches only the lists whose saved copy is more than a minute old, and shows a fresher
  copy made by another screen or a push without asking.

Measured on the emulator (requests): open the app 8 → 7, open a tab 3 → 1, switch back to a tab 4 → 0, return to
Home 7 → 0, open a read notice 1 → 0, return from a notice to the list 2 → 0, leave the app and come back 25 → 5,
a push while the list is open 11 → 3.
