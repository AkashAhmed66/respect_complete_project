import { http } from './client';
import { mapBadges } from './mappers';
import { forget, shared } from '../cache/contentCache';
import type { BadgesDto } from './dto';
import type { CounterName, NotificationCounts } from '../types/models';

const BADGES_REQUEST = 'request:/me/badges';
/** The badges read this recently are reused: Home, the tab bar and a push all ask for them at about the same time. */
const REUSE_MS = 2000;

/** The badge counts. Asking twice within a moment costs one request; `fresh` asks the server for real. */
export async function fetchBadges({
  fresh = false,
}: { fresh?: boolean } = {}): Promise<NotificationCounts> {
  if (fresh) {
    forget(BADGES_REQUEST);
  }
  return shared(
    BADGES_REQUEST,
    async () => {
      const { data } = await http.get<{ data: BadgesDto }>('/me/badges');
      return mapBadges(data.data);
    },
    REUSE_MS,
  );
}

/**
 * Clear one badge. The server answers with every badge as it is now, so no second request is needed; an older server
 * answers with nothing, and the caller reads the badges instead.
 */
export async function resetBadge(
  counter: CounterName,
): Promise<NotificationCounts | undefined> {
  const { data } = await http.post<{ data?: BadgesDto } | undefined>(
    `/me/badges/${counter}/reset`,
  );
  // What was read a moment ago is out of date now.
  forget(BADGES_REQUEST);
  return data?.data ? mapBadges(data.data) : undefined;
}
