import { contentApi, ticketsApi } from '../api';
import { pushedItemId, type PushEvent } from './pushEvents';
import { retryUntil } from '../utils/retryUntil';
import type { Page } from '../types/models';

type FirstPage = (cursor: null) => Promise<Page<{ id: number | string }>>;

/** The list a push about each screen belongs to. */
const LIST_FOR_SCREEN: Record<string, FirstPage> = {
  ViewNoticeScreen: contentApi.fetchNotices as FirstPage,
  ViewTipScreen: contentApi.fetchTips as FirstPage,
  ViewTrainingScreen: contentApi.fetchTrainings as FirstPage,
  survey: contentApi.fetchSurveys as FirstPage,
  happySurvey: contentApi.fetchHappiness as FirstPage,
  ViewTicketScreen: ticketsApi.fetchTickets as FirstPage,
};

const ALL_LISTS = Object.values(LIST_FOR_SCREEN);

/**
 * Keep the saved copies up to date when Firebase says something changed, even when the list is not on screen.
 * Fetching a first page saves it (see `cache/contentCache`), so the next time the list opens it already shows the
 * new item. A push about one screen refreshes that list, again until the new item is in it; coming back to the app
 * (or a push without a screen) refreshes all of them once.
 */
export async function syncContent(event: PushEvent): Promise<void> {
  const list =
    event.reason === 'resume' ? undefined : LIST_FOR_SCREEN[event.screen ?? ''];

  if (!list) {
    await Promise.allSettled(ALL_LISTS.map(fetchFirst => fetchFirst(null)));
    return;
  }
  const expected = pushedItemId(event);
  await retryUntil(async () => {
    const page = await list(null);
    return (
      expected === undefined ||
      page.items.some(item => String(item.id) === expected)
    );
  });
}
