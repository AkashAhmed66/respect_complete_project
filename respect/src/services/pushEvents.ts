/**
 * Push events fan-out.
 *
 * Exactly one Firebase subscription exists (see PushProvider). Screens that need to react to
 * incoming notifications subscribe here through `usePushRefresh` instead of each registering
 * their own Firebase listeners (which previously leaked on every render).
 */
export type PushEvent = {
  /** Why the event fired. */
  reason: 'foreground' | 'opened';
  /** The route name the server asked us to show (e.g. `ViewNoticeScreen`), if any. */
  screen?: string;
  /** The content item the notification is about, if any. */
  item?: unknown;
};

type Listener = (event: PushEvent) => void;

const listeners = new Set<Listener>();

export function subscribePush(listener: Listener): () => void {
  listeners.add(listener);
  return () => {
    listeners.delete(listener);
  };
}

export function emitPush(event: PushEvent): void {
  listeners.forEach(listener => listener(event));
}
