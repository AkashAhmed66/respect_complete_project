import { useEffect, useRef } from 'react';
import { subscribePush, type PushEvent } from '../services/pushEvents';

/**
 * Run `callback` whenever a push notification arrives or is opened.
 * The callback may change between renders without re-subscribing.
 */
export function usePushRefresh(callback: (event: PushEvent) => void): void {
  const latest = useRef(callback);
  latest.current = callback;

  useEffect(() => subscribePush(event => latest.current(event)), []);
}
