import { useCallback, useEffect, useRef, useState } from 'react';
import { useAuth } from '../context/AuthContext';
import { usePushRefresh } from './usePushRefresh';
import { pushedItemId, type PushEvent } from '../services/pushEvents';
import { retryUntil } from '../utils/retryUntil';
import type { FeedBase, ID, Page } from '../types/models';

export type FeedStatus = 'loading' | 'ready' | 'error';

interface Options<T extends FeedBase> {
  /** Load one page; `null` asks for the first page, otherwise the previous page's `nextCursor`. */
  fetchPage: (cursor: string | null) => Promise<Page<T>>;
  /**
   * The push `screen` names this list shows (for example `ViewNoticeScreen`). A push for any other screen is
   * ignored here, so a notice does not reload the tips list. Omit to react to every push.
   */
  pushScreens?: readonly string[];
  /**
   * Has the list caught up with what the push announced? Until it returns true the list is fetched again (a few
   * times, see `retryUntil`). The default: the pushed item's id is in the first page.
   */
  isSynced?: (items: T[], event: PushEvent) => boolean;
}

/** The default: the item the push is about is in the list (a push without an item only needs one reload). */
function containsPushedItem(items: FeedBase[], event: PushEvent): boolean {
  const expected = pushedItemId(event);
  return expected === undefined || items.some(i => String(i.id) === expected);
}

type LoadMode = 'initial' | 'refresh' | 'more' | 'silent';

/**
 * Cursor-paginated list of server-filtered content for the signed-in user. The server decides
 * what is visible, the order (newest first) and the `seen` flag; this hook only fetches pages,
 * appends the next page on `loadMore`, and supports pull-to-refresh, retry and live refresh: when a
 * push says something new was published (or the app comes back to the foreground) the first page is
 * fetched again, and again if the new item has not shown up yet.
 */
export function useFeed<T extends FeedBase>({
  fetchPage,
  pushScreens,
  isSynced,
}: Options<T>) {
  const { user } = useAuth();
  const [items, setItems] = useState<T[]>([]);
  const [status, setStatus] = useState<FeedStatus>('loading');
  const [refreshing, setRefreshing] = useState(false);
  const [loadingMore, setLoadingMore] = useState(false);
  const [nextCursor, setNextCursor] = useState<string | null>(null);
  const cursorRef = useRef<string | null>(null);
  const requestId = useRef(0);
  const signedIn = user != null;

  // Keep the latest callback without retriggering effects.
  const fetchRef = useRef(fetchPage);
  fetchRef.current = fetchPage;
  const syncedRef = useRef(isSynced);
  syncedRef.current = isSynced;
  const screensRef = useRef(pushScreens);
  screensRef.current = pushScreens;
  const mounted = useRef(true);
  const syncRun = useRef(0);

  useEffect(() => {
    mounted.current = true;
    return () => {
      mounted.current = false;
    };
  }, []);

  const load = useCallback(
    async (mode: LoadMode) => {
      if (!signedIn) {
        return;
      }
      const id = ++requestId.current;
      if (mode === 'initial') setStatus('loading');
      if (mode === 'refresh') setRefreshing(true);
      if (mode === 'more') setLoadingMore(true);

      try {
        const page = await fetchRef.current(
          mode === 'more' ? cursorRef.current : null,
        );
        if (id !== requestId.current) {
          return; // a newer request superseded this one
        }
        setItems(prev => {
          const merged =
            mode === 'more' ? [...prev, ...page.items] : page.items;
          // Keep the server order; drop duplicates if the list shifted between pages.
          return [...new Map(merged.map(item => [item.id, item])).values()];
        });
        cursorRef.current = page.nextCursor;
        setNextCursor(page.nextCursor);
        setStatus('ready');
      } catch {
        if (id === requestId.current) {
          // Keep stale data on a failed refresh; only show the error state when we have none.
          setStatus(current =>
            current === 'ready' && mode !== 'initial' ? 'ready' : 'error',
          );
        }
      } finally {
        if (id === requestId.current) {
          setRefreshing(false);
          setLoadingMore(false);
        }
      }
    },
    [signedIn],
  );

  useEffect(() => {
    load('initial');
  }, [load, user?.id]);

  /**
   * A push (or a return to the app) says the server has news: fetch the first page until it holds it. A newer
   * push, a manual refresh or leaving the screen takes over from a run that is still waiting to try again.
   */
  const syncWithServer = useCallback(
    async (event: PushEvent) => {
      if (!signedIn) {
        return;
      }
      const run = ++syncRun.current;
      await retryUntil(
        async () => {
          const id = ++requestId.current;
          const page = await fetchRef.current(null);
          if (!mounted.current) {
            return true;
          }
          if (id !== requestId.current) {
            return false; // another load finished in between: look again
          }
          setItems(() => [...new Map(page.items.map(i => [i.id, i])).values()]);
          cursorRef.current = page.nextCursor;
          setNextCursor(page.nextCursor);
          setStatus('ready');
          return (syncedRef.current ?? containsPushedItem)(page.items, event);
        },
        { cancelled: () => run !== syncRun.current || !mounted.current },
      );
    },
    [signedIn],
  );

  usePushRefresh(event => {
    const screens = screensRef.current;
    const other =
      event.reason !== 'resume' &&
      screens !== undefined &&
      event.screen !== undefined &&
      !screens.includes(event.screen);
    if (!other) {
      syncWithServer(event);
    }
  });

  const hasMore = nextCursor !== null;
  const refresh = useCallback(() => load('refresh'), [load]);
  const retry = useCallback(() => load('initial'), [load]);
  /** Reload the first page without any spinner (e.g. when returning to the screen). */
  const reload = useCallback(() => load('silent'), [load]);
  const loadMore = useCallback(() => {
    if (cursorRef.current !== null && !loadingMore && status === 'ready') {
      load('more');
    }
  }, [loadingMore, status, load]);

  /** Mark one item as seen locally (e.g. after opening it) without refetching. */
  const markSeen = useCallback((itemId: ID) => {
    setItems(prev =>
      prev.map(item => (item.id === itemId ? { ...item, seen: true } : item)),
    );
  }, []);

  return {
    items,
    status,
    refreshing,
    loadingMore,
    hasMore,
    refresh,
    retry,
    reload,
    loadMore,
    markSeen,
  };
}
