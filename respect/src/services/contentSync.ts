import { contentApi, ticketsApi } from '../api';
import {
  FRESH_MS,
  forget,
  isFresh,
  pageKey,
  peek,
} from '../cache/contentCache';
import { ticketIsUpToDate } from '../components/ticket/ticketLogic';
import { pushedItemId, type PushEvent } from './pushEvents';
import { retryUntil } from '../utils/retryUntil';
import type { Page } from '../types/models';

type Row = { id: number | string; status?: string };

interface List {
  key: string;
  /** Fetches the first page, which saves it (see `cache/contentCache`). */
  fetch: (cursor: null) => Promise<Page<Row>>;
  /** Has the list caught up with the push? Default: the pushed item is in it. */
  isSynced?: (items: Row[], event: PushEvent) => boolean;
}

const list = (
  path: string,
  fetch: (cursor: null) => Promise<Page<Row>>,
  isSynced?: List['isSynced'],
): List => ({ key: pageKey(path), fetch, isSynced });

/** The list a push about each screen belongs to. */
const LIST_FOR_SCREEN: Record<string, List> = {
  ViewNoticeScreen: list('/notices', contentApi.fetchNotices as List['fetch']),
  ViewTipScreen: list('/tips', contentApi.fetchTips as List['fetch']),
  ViewTrainingScreen: list(
    '/trainings',
    contentApi.fetchTrainings as List['fetch'],
  ),
  survey: list('/surveys', contentApi.fetchSurveys as List['fetch']),
  happySurvey: list(
    '/happiness-surveys',
    contentApi.fetchHappiness as List['fetch'],
  ),
  ViewTicketScreen: list(
    '/tickets',
    ticketsApi.fetchTickets as List['fetch'],
    ticketIsUpToDate,
  ),
};

const ALL_LISTS = Object.values(LIST_FOR_SCREEN);

/** The push run that is current for each list: a newer push takes over from one still waiting to try again. */
const runs = new Map<string, number>();

/**
 * The one place that reacts to Firebase (and to coming back to the app) for the lists. It fetches each list's first
 * page once, which saves it; every screen that shows the list (and Home) picks the saved copy up, so ten screens
 * cost one request.
 *
 * - A push about a screen refreshes that list, again until the pushed item shows up (the push can arrive before the
 *   API serves it).
 * - Coming back to the app refreshes only the lists the person has already opened and whose copy is more than a
 *   minute old. A list nobody opened is fetched when it is opened, and a copy fetched seconds ago is still good.
 */
export async function syncContent(event: PushEvent): Promise<void> {
  const target =
    event.reason === 'resume' ? undefined : LIST_FOR_SCREEN[event.screen ?? ''];

  if (!target) {
    await Promise.allSettled(
      ALL_LISTS.filter(item => {
        const entry = peek(item.key);
        return entry !== undefined && !isFresh(entry, FRESH_MS);
      }).map(item => item.fetch(null)),
    );
    return;
  }

  const run = (runs.get(target.key) ?? 0) + 1;
  runs.set(target.key, run);
  const synced = target.isSynced;
  const expected = pushedItemId(event);
  await retryUntil(
    async attempt => {
      // The first read may reuse one made a moment ago; a retry means that answer was too old.
      if (attempt > 0) {
        forget(target.key);
      }
      const page = await target.fetch(null);
      if (synced) {
        return synced(page.items, event);
      }
      return (
        expected === undefined ||
        page.items.some(item => String(item.id) === expected)
      );
    },
    { cancelled: () => runs.get(target.key) !== run },
  );
}
