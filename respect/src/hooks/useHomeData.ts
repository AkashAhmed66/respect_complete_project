import { useCallback, useRef, useState } from 'react';
import { useFocusEffect } from '@react-navigation/native';
import { contentApi, ticketsApi } from '../api';
import { useAuth } from '../context/AuthContext';
import { useNotificationCounts } from '../context/NotificationCountsContext';
import { EMPTY_LISTS, type HomeLists } from '../components/home/homeLogic';
import { usePushRefresh } from './usePushRefresh';
import type { Page } from '../types/models';

export type HomeStatus = 'loading' | 'ready';

/** Home is not refetched on every focus when it was loaded this recently. */
const FRESH_MS = 20_000;

/**
 * The newest few notices, tips, trainings, quizzes, surveys and grievances for Home. Each is fetched on its own, so
 * one failing (or slow) does not blank the rest: a failed list keeps what it had. Reloads when Home comes back into
 * view, when a push arrives, and on pull-to-refresh.
 */
export function useHomeData() {
  const { user } = useAuth();
  const { refresh: refreshCounts } = useNotificationCounts();
  const [lists, setLists] = useState<HomeLists>(EMPTY_LISTS);
  const [status, setStatus] = useState<HomeStatus>('loading');
  const [refreshing, setRefreshing] = useState(false);
  const request = useRef(0);
  const loadedAt = useRef(0);
  const userId = user?.id;

  const load = useCallback(
    async (pull: boolean) => {
      if (userId === undefined) {
        return;
      }
      const mine = ++request.current;
      if (pull) {
        setRefreshing(true);
      }

      const results = await Promise.allSettled([
        contentApi.fetchNotices(null, 3),
        contentApi.fetchTips(null, 3),
        contentApi.fetchTrainings(null, 3),
        contentApi.fetchSurveys(null, 10),
        contentApi.fetchHappiness(null, 10),
        ticketsApi.fetchTickets(null, 10),
        refreshCounts(),
      ]);
      if (mine !== request.current) {
        return; // a newer load took over
      }

      const items = <T>(
        result: PromiseSettledResult<Page<T>>,
        previous: T[],
      ): T[] => (result.status === 'fulfilled' ? result.value.items : previous);

      setLists(previous => ({
        notices: items(results[0], previous.notices),
        tips: items(results[1], previous.tips),
        trainings: items(results[2], previous.trainings),
        surveys: items(results[3], previous.surveys),
        happiness: items(results[4], previous.happiness),
        tickets: items(results[5], previous.tickets),
      }));
      loadedAt.current = Date.now();
      setStatus('ready');
      setRefreshing(false);
    },
    [userId, refreshCounts],
  );

  useFocusEffect(
    useCallback(() => {
      if (Date.now() - loadedAt.current > FRESH_MS) {
        load(false);
      }
    }, [load]),
  );

  usePushRefresh(() => {
    load(false);
  });

  return { lists, status, refreshing, refresh: () => load(true) };
}
