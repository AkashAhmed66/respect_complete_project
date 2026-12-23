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
import { load as loadSaved, save } from '../cache/contentCache';
import { subscribePush } from '../services/pushEvents';
import { retryUntil } from '../utils/retryUntil';
import { useAuth } from './AuthContext';
import type { CounterName, NotificationCounts } from '../types/models';

const BADGES_KEY = 'badges';

const EMPTY: NotificationCounts = {
  notice: 0,
  tips: 0,
  quiz: 0,
  survey: 0,
  ticket: 0,
  training: 0,
  more: 0,
};

/**
 * Waits before each read of the badges after a push. The dashboard raises the counters around the time it sends the
 * push, so the first read may still see the old numbers: it is repeated (a few times, then it stops).
 */
const PUSH_REFRESH_DELAYS_MS = [800, 1500, 2500, 4000, 6000] as const;

/** Which badge a push raises, by the screen the push opens. */
const COUNTER_FOR_SCREEN: Record<string, CounterName> = {
  ViewNoticeScreen: 'notice',
  ViewTipScreen: 'tips',
  ViewTrainingScreen: 'training',
  survey: 'quiz',
  happySurvey: 'survey',
  ViewTicketScreen: 'ticket',
};

/** Chat changes that are pushed silently and never raise the badge. */
const SILENT_EVENTS = ['edited', 'deleted'];

interface RefreshOptions {
  /** Ask the server for real, even if the badges were read a moment ago (a pull to refresh). */
  fresh?: boolean;
  /** Do nothing if the badges were read less than this long ago. */
  maxAgeMs?: number;
}

interface CountsContextValue {
  counts: NotificationCounts;
  refresh: (options?: RefreshOptions) => Promise<void>;
  /**
   * The user opened a section: clear its badge. Does nothing when the badge is already 0 (no request), and asking
   * twice at once (the tab and the screen both do) sends one.
   */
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
  const countsRef = useRef(counts);
  countsRef.current = counts;
  const mounted = useRef(true);
  const syncRun = useRef(0);
  /** When the badges were last read from the server (ms since 1970). */
  const lastRead = useRef(0);
  /** A reset that is on its way, per badge. */
  const clearing = useRef(new Map<CounterName, Promise<void>>());

  /** Show and keep new counts. */
  const apply = useCallback((next: NotificationCounts) => {
    save(BADGES_KEY, next);
    lastRead.current = Date.now();
    setCounts({ ...EMPTY, ...next });
  }, []);

  const refresh = useCallback(
    async ({ fresh = false, maxAgeMs = 0 }: RefreshOptions = {}) => {
      if (userId == null) {
        setCounts(EMPTY);
        return;
      }
      if (maxAgeMs > 0 && Date.now() - lastRead.current < maxAgeMs) {
        return;
      }
      // Show the last known numbers while the new ones load (nothing yet means nothing was saved).
      loadSaved<NotificationCounts>(BADGES_KEY).then(saved => {
        if (saved && mounted.current) {
          setCounts(current =>
            Object.values(current).some(n => n > 0) ? current : saved.value,
          );
        }
      });
      try {
        apply(await badgesApi.fetchBadges({ fresh }));
      } catch {
        // Badges are cosmetic; keep the last known values on failure.
      }
    },
    [userId, apply],
  );

  const flush = useCallback(
    (counter: CounterName): Promise<void> => {
      if (userId == null || countsRef.current[counter] === 0) {
        return Promise.resolve();
      }
      const running = clearing.current.get(counter);
      if (running) {
        return running;
      }
      const request = (async () => {
        try {
          const next = await badgesApi.resetBadge(counter);
          if (next) {
            apply(next);
          } else {
            await refresh({ fresh: true }); // an older server answers with nothing
          }
        } catch {
          // See above.
        } finally {
          clearing.current.delete(counter);
        }
      })();
      clearing.current.set(counter, request);
      return request;
    },
    [userId, refresh, apply],
  );

  useEffect(() => {
    refresh();
  }, [refresh]);

  // A push (or a return to the app) means the badges may have changed: read them again, and again until the
  // badge the push is about has gone up. The Home tiles and the tab bar follow `counts` at once.
  useEffect(
    () =>
      subscribePush(event => {
        if (userId == null) {
          return;
        }
        const counter =
          event.reason === 'resume'
            ? undefined
            : COUNTER_FOR_SCREEN[event.screen ?? ''];
        const raises =
          counter !== undefined && !SILENT_EVENTS.includes(event.event ?? '');
        const before = counter !== undefined ? countsRef.current[counter] : 0;
        const run = ++syncRun.current;

        retryUntil(
          async attempt => {
            // The first read may reuse one made a moment ago by another screen; a retry is asking because the
            // first answer was too old, so it goes to the server.
            const next = await badgesApi.fetchBadges({ fresh: attempt > 0 });
            if (!mounted.current) {
              return true;
            }
            apply(next);
            return !raises || counter === undefined || next[counter] > before;
          },
          {
            delays: event.reason === 'resume' ? [0] : PUSH_REFRESH_DELAYS_MS,
            cancelled: () => run !== syncRun.current || !mounted.current,
          },
        );
      }),
    [userId, apply],
  );

  useEffect(() => {
    mounted.current = true;
    return () => {
      mounted.current = false;
    };
  }, []);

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
