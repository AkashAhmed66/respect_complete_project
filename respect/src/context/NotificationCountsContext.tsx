import React, {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useRef,
  useState,
} from 'react';
import { badgesApi } from '../api';
import { subscribePush } from '../services/pushEvents';
import { useAuth } from './AuthContext';
import type { CounterName, NotificationCounts } from '../types/models';

const EMPTY: NotificationCounts = {
  notice: 0,
  tips: 0,
  quiz: 0,
  survey: 0,
  ticket: 0,
  training: 0,
  more: 0,
};

/** The server updates counters just after it sends a push; give it a moment before reading. */
const PUSH_REFRESH_DELAY_MS = 1500;

interface CountsContextValue {
  counts: NotificationCounts;
  refresh: () => Promise<void>;
  /** Reset one badge (the user opened that section). */
  flush: (counter: CounterName) => Promise<void>;
}

const CountsContext = createContext<CountsContextValue | undefined>(undefined);

export function NotificationCountsProvider({
  children,
}: {
  children: React.ReactNode;
}) {
  const { user } = useAuth();
  const [counts, setCounts] = useState<NotificationCounts>(EMPTY);
  const userId = user?.id;
  const timer = useRef<ReturnType<typeof setTimeout> | null>(null);

  const refresh = useCallback(async () => {
    if (userId == null) {
      setCounts(EMPTY);
      return;
    }
    try {
      const next = await badgesApi.fetchBadges();
      setCounts({ ...EMPTY, ...next });
    } catch {
      // Badges are cosmetic; keep the last known values on failure.
    }
  }, [userId]);

  const flush = useCallback(
    async (counter: CounterName) => {
      if (userId == null) {
        return;
      }
      try {
        await badgesApi.resetBadge(counter);
        await refresh();
      } catch {
        // See above.
      }
    },
    [userId, refresh],
  );

  useEffect(() => {
    refresh();
  }, [refresh]);

  useEffect(
    () =>
      subscribePush(() => {
        if (timer.current) clearTimeout(timer.current);
        timer.current = setTimeout(refresh, PUSH_REFRESH_DELAY_MS);
      }),
    [refresh],
  );

  useEffect(
    () => () => {
      if (timer.current) clearTimeout(timer.current);
    },
    [],
  );

  const value = useMemo(
    () => ({ counts, refresh, flush }),
    [counts, refresh, flush],
  );
  return (
    <CountsContext.Provider value={value}>{children}</CountsContext.Provider>
  );
}

export function useNotificationCounts(): CountsContextValue {
  const ctx = useContext(CountsContext);
  if (!ctx) {
    throw new Error(
      'useNotificationCounts must be used inside <NotificationCountsProvider>',
    );
  }
  return ctx;
}
