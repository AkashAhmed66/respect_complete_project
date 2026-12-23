import { useCallback, useEffect, useRef, useState } from 'react';
import { useAuth } from '../context/AuthContext';
import {
  forget,
  isFresh,
  load as loadSaved,
  patch,
  peek,
  subscribe,
} from '../cache/contentCache';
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
  /**
   * Where this list's first page is saved (see `cache/contentCache`). With it the list opens at once from the
   * saved copy, fetches a fresh one behind it, and keeps showing the saved one when the phone is offline.
   */
  cacheKey?: string;
}

/** The default: the item the push is about is in the list (a push without an item only needs one reload). */
function containsPushedItem(items: FeedBase[], event: PushEvent): boolean {
  const expected = pushedItemId(event);
  return expected === undefined || items.some(i => String(i.id) === expected);
}

type LoadMode = 'initial' | 'refresh' | 'more' | 'silent';

/** A saved copy younger than this is not fetched again when the list opens or comes back into view. */
const FRESH_ON_OPEN_MS = 30_000;

/** Same items, in the same order, with the same read flags: nothing to show again. */
function samePage(a: FeedBase[], b: FeedBase[]): boolean {
  return (
    a.length === b.length &&
    a.every((item, i) => item.id === b[i].id && item.seen === b[i].seen)
  );
}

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
  cacheKey,
}: Options<T>) {
  const { user } = useAuth();
  // The saved copy, if it is already in memory: the first render shows it, with no loading state.
  const [saved] = useState(() =>
    cacheKey ? peek<Page<T>>(cacheKey)?.value : undefined,
  );
  const [items, setItems] = useState<T[]>(saved?.items ?? []);
  const [status, setStatus] = useState<FeedStatus>(saved ? 'ready' : 'loading');
  const [refreshing, setRefreshing] = useState(false);
  const [loadingMore, setLoadingMore] = useState(false);
  const [nextCursor, setNextCursor] = useState<string | null>(
    saved?.nextCursor ?? null,
  );
  /** The last fetch failed, so what is on screen is the saved copy. */
  const [offline, setOffline] = useState(false);
  const hasData = useRef(saved !== undefined);
  /** The latest fetch failed (so a copy that turns up afterwards is the only thing there is to show). */
  const fetchFailed = useRef(false);
  const cursorRef = useRef<string | null>(saved?.nextCursor ?? null);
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
        setOffline(false);
        fetchFailed.current = false;
        hasData.current = true;
      } catch {
        if (id === requestId.current) {
          fetchFailed.current = true;
          // A failed fetch never replaces what is already on screen (a refresh, or the saved copy): it only
          // says so. The error state is for when there is nothing to show.
          if (hasData.current) {
            setStatus('ready');
            setOffline(true);
          } else {
            setStatus('error');
          }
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
    if (hasData.current) {
      // A saved copy is already on screen. Refresh it quietly, unless it is only seconds old.
      const entry = cacheKey ? peek(cacheKey) : undefined;
      if (!(entry && isFresh(entry, FRESH_ON_OPEN_MS))) {
        load('silent');
      }
    } else {
      load('initial');
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [load, user?.id]);

  // Not in memory yet (the app was just opened): read the copy saved on the device. If the server answers first,
  // its answer wins.
  useEffect(() => {
    if (!cacheKey || hasData.current) {
      return;
    }
    loadSaved<Page<T>>(cacheKey).then(entry => {
      if (entry && mounted.current && !hasData.current) {
        hasData.current = true;
        cursorRef.current = entry.value.nextCursor;
        setItems(entry.value.items);
        setNextCursor(entry.value.nextCursor);
        setStatus('ready');
        setOffline(fetchFailed.current);
      }
    });
  }, [cacheKey]);

  // Someone else fetched this list (Home, a push, the app coming back): show it, no request of our own.
  useEffect(() => {
    if (!cacheKey) {
      return undefined;
    }
    return subscribe<Page<T>>(cacheKey, page => {
      if (!mounted.current) {
        return;
      }
      hasData.current = true;
      fetchFailed.current = false;
      cursorRef.current = page.nextCursor;
      setNextCursor(page.nextCursor);
      setItems(current =>
        samePage(current, page.items) ? current : page.items,
      );
      setStatus('ready');
      setOffline(false);
    });
  }, [cacheKey]);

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
          setOffline(false);
          hasData.current = true;
          return (syncedRef.current ?? containsPushedItem)(page.items, event);
        },
        { cancelled: () => run !== syncRun.current || !mounted.current },
      );
    },
    [signedIn],
  );

  usePushRefresh(event => {
    if (cacheKey) {
      // The push coordinator (services/contentSync) fetches this list once for every screen that shows it, and the
      // subscription above shows the result.
      return;
    }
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
  // A person asked: go to the server even if the list was fetched a moment ago.
  const refresh = useCallback(() => {
    if (cacheKey) {
      forget(cacheKey);
    }
    return load('refresh');
  }, [load, cacheKey]);
  const retry = useCallback(() => {
    if (cacheKey) {
      forget(cacheKey);
    }
    return load('initial');
  }, [load, cacheKey]);
  /**
   * Reload the first page without any spinner (when returning to the screen). Skipped when the saved copy is only
   * seconds old: it was fetched by whoever showed this list last.
   */
  const reload = useCallback(() => {
    const entry = cacheKey ? peek(cacheKey) : undefined;
    if (entry && isFresh(entry, FRESH_ON_OPEN_MS)) {
      return Promise.resolve();
    }
    return load('silent');
  }, [load, cacheKey]);
  const loadMore = useCallback(() => {
    if (cursorRef.current !== null && !loadingMore && status === 'ready') {
      load('more');
    }
  }, [loadingMore, status, load]);

  /** Mark one item as seen locally (e.g. after opening it) without refetching. */
  const markSeen = useCallback(
    (itemId: ID) => {
      const mark = (list: T[]) =>
        list.map(item => (item.id === itemId ? { ...item, seen: true } : item));
      setItems(mark);
      if (cacheKey) {
        patch<Page<T>>(cacheKey, page => ({
          ...page,
          items: mark(page.items),
        }));
      }
    },
    [cacheKey],
  );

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
    offline,
  };
}
