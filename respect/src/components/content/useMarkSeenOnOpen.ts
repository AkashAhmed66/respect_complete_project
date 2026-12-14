import { useEffect, useRef } from 'react';
import { seenApi } from '../../api';
import { useAuth } from '../../context/AuthContext';
import type { ID, SeenType } from '../../types/models';

/** Tell the server the user opened this item (`POST /{type}/{id}/seen`). Once per item and user. */
export function useMarkSeenOnOpen(type: SeenType, itemId: ID): void {
  const { user } = useAuth();
  const userId = user?.id;
  const sentFor = useRef<string | null>(null);

  useEffect(() => {
    if (userId == null) {
      return;
    }
    const key = `${type}:${itemId}:${userId}`;
    if (sentFor.current === key) {
      return;
    }
    sentFor.current = key;
    seenApi.markSeen(type, itemId).catch(() => {
      // Fire-and-forget: the "seen" dot is cosmetic and the list re-syncs on its next load.
    });
  }, [type, itemId, userId]);
}
