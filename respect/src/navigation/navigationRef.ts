import { createNavigationContainerRef } from '@react-navigation/native';
import { mapLegacyPushItem } from '../api/mappers';
import type { RootParamList } from './types';

/** Lets non-component code (push handlers) navigate. */
export const navigationRef = createNavigationContainerRef<RootParamList>();

/** Which tab hosts each server-targeted screen. */
const TAB_FOR_SCREEN: Record<
  string,
  'home' | 'Notice' | 'Tips' | 'Grievances'
> = {
  ViewNoticeScreen: 'Notice',
  ViewTipScreen: 'Tips',
  ViewTrainingScreen: 'home',
  survey: 'home',
  happySurvey: 'home',
  ViewTicketScreen: 'Grievances',
};

let pending: { screen: string; item: unknown } | null = null;

/** Replay a push-open that arrived before the navigator was ready (cold start). Call from `onReady`. */
export function flushPendingPush(): void {
  if (pending) {
    const { screen, item } = pending;
    pending = null;
    openFromPush(screen, item);
  }
}

/**
 * Open the screen a push notification asked for. If the navigator is not ready yet the
 * request is queued and replayed by `flushPendingPush`. Returns false for unknown targets.
 */
export function openFromPush(
  screen: string | undefined,
  item: unknown,
): boolean {
  if (!screen) {
    return false;
  }
  const tab = TAB_FOR_SCREEN[screen];
  if (!tab) {
    return false;
  }
  if (!navigationRef.isReady()) {
    pending = { screen, item };
    return true;
  }
  const isList = screen === 'survey' || screen === 'happySurvey';
  // The dashboard still sends the legacy item JSON; turn it into the app's models first.
  const params = isList ? undefined : mapLegacyPushItem(screen, item);
  if (!isList && !params) {
    return false;
  }
  // `initial: false` keeps the tab's list underneath so Back returns to it.
  (navigationRef.navigate as (name: string, params: unknown) => void)(tab, {
    screen,
    params,
    initial: false,
  });
  return true;
}
