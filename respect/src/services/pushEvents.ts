/**
 * Push events fan-out.
 *
 * Exactly one Firebase subscription exists (see PushProvider). Screens that need to react to
 * incoming notifications subscribe here through `usePushRefresh` instead of each registering
 * their own Firebase listeners (which previously leaked on every render).
 */
export type PushEvent = {
  /**
   * Why the event fired: a notification arrived while the app was open (`foreground`), the user tapped one
   * (`opened`), or the app came back to the foreground and anything may have changed meanwhile (`resume`).
   */
  reason: 'foreground' | 'opened' | 'resume';
  /** The route name the server asked us to show (e.g. `ViewNoticeScreen`), if any. */
  screen?: string;
  /** The content item the notification is about, if any. */
  item?: unknown;
  /**
   * What happened to a grievance conversation: `reply`, `closed`, `edited` or `deleted` (the dashboard sets it on
   * chat pushes only).
   */
  event?: string;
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

/** The id of the item a push is about, as text (the dashboard sends it as a number), or undefined when it has none. */
export function pushedItemId(event: PushEvent): string | undefined {
  const item = event.item;
  if (item && typeof item === 'object' && 'id' in item) {
    const id = (item as { id: unknown }).id;
    if (typeof id === 'number' || typeof id === 'string') {
      return String(id);
    }
  }
  return undefined;
}
