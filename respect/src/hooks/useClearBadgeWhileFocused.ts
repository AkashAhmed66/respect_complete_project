import { useEffect, useRef } from 'react';
import { useIsFocused } from '@react-navigation/native';
import { useNotificationCounts } from '../context/NotificationCountsContext';
import type { CounterName } from '../types/models';

interface Options {
  /**
   * The tab bar already clears the badge when the tab is first opened; set this on a tab's own screen so that first
   * opening is not cleared twice. Coming back to the screen later (from a detail page) still clears it.
   */
  skipFirstOpen?: boolean;
}

/**
 * Keeps a badge at zero while its screen is the one being looked at: opening the screen clears it, and so does
 * anything that raises it afterwards (a push for new content while the user is already on that list).
 */
export function useClearBadgeWhileFocused(
  counter: CounterName,
  { skipFirstOpen = false }: Options = {},
): void {
  const { counts, flush } = useNotificationCounts();
  const focused = useIsFocused();
  const value = counts[counter];
  const opened = useRef(false);
  const first = useRef(true);

  useEffect(() => {
    if (!focused) {
      opened.current = false;
      return;
    }
    if (!opened.current) {
      // Just opened (or came back to).
      opened.current = true;
      const skip = skipFirstOpen && first.current;
      first.current = false;
      if (!skip) {
        flush(counter);
      }
      return;
    }
    if (value > 0) {
      // Raised while the user is looking at it.
      flush(counter);
    }
  }, [focused, value, counter, flush, skipFirstOpen]);
}
