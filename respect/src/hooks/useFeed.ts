import { useCallback, useEffect, useRef, useState } from 'react';
import { useAuth } from '../context/AuthContext';
import { usePushRefresh } from './usePushRefresh';
import type { FeedBase, ID, Page } from '../types/models';

export type FeedStatus = 'loading' | 'ready' | 'error';

interface Options<T extends FeedBase> {
  /** Load one page; `null` asks for the first page, otherwise the previous page's `nextCursor`. */
  fetchPage: (cursor: string | null) => Promise<Page<T>>;
}

type LoadMode = 'initial' | 'refresh' | 'more' | 'silent';

/**
 * Cursor-paginated list of server-filtered content for the signed-in user. The server decides
 * what is visible, the order (newest first) and the `seen` flag; this hook only fetches pages,
 * appends the next page on `loadMore`, and supports pull-to-refresh, retry and live refresh on
 * push notifications.
 */
export function useFeed<T extends FeedBase>({ fetchPage }: Options<T>) {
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

  usePushRefresh(() => {
    load('silent');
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
