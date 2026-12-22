import { useCallback, useEffect, useRef, useState } from 'react';
import { useFocusEffect, useIsFocused } from '@react-navigation/native';
import { contentApi, ticketsApi } from '../api';
import {
  FRESH_MS,
  forget,
  load as loadSaved,
  pageKey,
  peek,
  subscribe,
} from '../cache/contentCache';
import { useAuth } from '../context/AuthContext';
import { useNotificationCounts } from '../context/NotificationCountsContext';
import { EMPTY_LISTS, type HomeLists } from '../components/home/homeLogic';
import { usePushRefresh } from './usePushRefresh';
import type { Page } from '../types/models';

export type HomeStatus = 'loading' | 'ready';

type Name = keyof HomeLists;

interface Source {
  /** How many Home shows (and asks the server for when it has to). */
  perPage: number;
  fetch: (cursor: null, perPage: number) => Promise<Page<unknown>>;
  /** Where the full first page of the list is saved: the list screen and every push refresh keep it current. */
  full: string;
  /** Where Home's own short page is saved. */
  short: string;
}

const source = (
  path: string,
  perPage: number,
  fetch: Source['fetch'],
): Source => ({
  perPage,
  fetch,
  full: pageKey(path),
  short: pageKey(path, perPage),
});

const SOURCES: Record<Name, Source> = {
  notices: source('/notices', 3, contentApi.fetchNotices),
  tips: source('/tips', 3, contentApi.fetchTips),
  trainings: source('/trainings', 3, contentApi.fetchTrainings),
  surveys: source('/surveys', 10, contentApi.fetchSurveys),
  happiness: source('/happiness-surveys', 10, contentApi.fetchHappiness),
  tickets: source('/tickets', 10, ticketsApi.fetchTickets),
};

const NAMES = Object.keys(SOURCES) as Name[];

type Items = Record<string, unknown[]>;

/**
 * The newest copy of one list that is already saved, cut to what Home shows: the full first page (fetched by the
 * list screen or a push) or Home's own short page, whichever is newer.
 */
function newestSaved(
  name: Name,
): { items: unknown[]; savedAt: number } | undefined {
  const { full, short, perPage } = SOURCES[name];
  const a = peek<Page<unknown>>(full);
  const b = peek<Page<unknown>>(short);
  const best = a && (!b || a.savedAt >= b.savedAt) ? a : b;
  return best
    ? { items: best.value.items.slice(0, perPage), savedAt: best.savedAt }
    : undefined;
}

function savedLists(): HomeLists | undefined {
  const lists: Items = { ...EMPTY_LISTS };
  let any = false;
  for (const name of NAMES) {
    const saved = newestSaved(name);
    if (saved) {
      any = true;
      lists[name] = saved.items;
    }
  }
  return any ? (lists as unknown as HomeLists) : undefined;
}

/**
 * The newest few notices, tips, trainings, quizzes, surveys and grievances for Home.
 *
 * Home asks the server only for a list whose saved copy is more than a minute old. A list that another screen or a
 * push has just fetched is shown from that copy, with no request. One list failing does not blank the rest: a failed
 * list keeps what it had.
 */
export function useHomeData() {
  const { user } = useAuth();
  const { refresh: refreshCounts } = useNotificationCounts();
  // Open on the saved copy (no skeleton) and refresh it behind the scenes.
  const [saved] = useState(savedLists);
  const [lists, setLists] = useState<HomeLists>(saved ?? EMPTY_LISTS);
  const [status, setStatus] = useState<HomeStatus>(saved ? 'ready' : 'loading');
  const [refreshing, setRefreshing] = useState(false);
  const request = useRef(0);
  const userId = user?.id;

  const show = useCallback((name: Name, items: unknown[]) => {
    setLists(previous => ({ ...previous, [name]: items }));
  }, []);

  /** Fetch Home's short page of one list. */
  const fetchList = useCallback(async (name: Name) => {
    const { fetch, perPage } = SOURCES[name];
    const page = await fetch(null, perPage);
    return page.items;
  }, []);

  /** Bring the lists up to date: copies that are fresh are shown as they are, stale ones are fetched. */
  const sync = useCallback(
    async (everything: boolean) => {
      if (userId === undefined) {
        return;
      }
      const mine = ++request.current;
      await Promise.allSettled(
        NAMES.map(async name => {
          const copy = newestSaved(name);
          if (!everything && copy && Date.now() - copy.savedAt < FRESH_MS) {
            show(name, copy.items);
            return;
          }
          if (everything) {
            forget(SOURCES[name].short);
          }
          show(name, await fetchList(name));
        }),
      );
      if (mine === request.current) {
        setStatus('ready');
      }
    },
    [userId, show, fetchList],
  );

  // Another screen (the list itself, a push, the app coming back) saved a newer copy: show it, no request of ours.
  useEffect(() => {
    const stops = NAMES.flatMap(name => {
      const { full, short, perPage } = SOURCES[name];
      return [
        subscribe<Page<unknown>>(full, page =>
          show(name, page.items.slice(0, perPage)),
        ),
        subscribe<Page<unknown>>(short, page => show(name, page.items)),
      ];
    });
    return () => stops.forEach(stop => stop());
  }, [show]);

  // Just opened the app: nothing in memory yet, so read what was saved on the device.
  useEffect(() => {
    if (saved || userId === undefined) {
      return;
    }
    Promise.all(
      NAMES.map(name => loadSaved<Page<unknown>>(SOURCES[name].short)),
    ).then(entries => {
      if (request.current !== 0 || !entries.some(Boolean)) {
        return; // the server answered first, or nothing was saved
      }
      const next: Items = { ...EMPTY_LISTS };
      NAMES.forEach((name, index) => {
        next[name] = entries[index]?.value.items ?? [];
      });
      setLists(next as unknown as HomeLists);
      setStatus('ready');
    });
  }, [saved, userId]);

  useFocusEffect(
    useCallback(() => {
      sync(false);
    }, [sync]),
  );

  // Coming back to the app with Home in front: look at the lists that have gone stale. A push needs nothing here: the
  // push coordinator saves the list it is about and Home shows that copy.
  const focused = useIsFocused();
  usePushRefresh(event => {
    if (event.reason === 'resume' && focused) {
      sync(false);
    }
  });

  const refresh = useCallback(async () => {
    setRefreshing(true);
    try {
      await Promise.allSettled([sync(true), refreshCounts({ fresh: true })]);
    } finally {
      setRefreshing(false);
    }
  }, [sync, refreshCounts]);

  return { lists, status, refreshing, refresh };
}
