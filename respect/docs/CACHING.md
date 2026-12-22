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
