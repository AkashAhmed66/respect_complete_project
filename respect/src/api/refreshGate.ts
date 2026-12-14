/**
 * A token refresh rotates the token (the old one is revoked). Requests started while a refresh
 * is in flight wait for it, so they never go out with a token that is about to be revoked.
 */
let inFlight: Promise<unknown> | null = null;

export function trackRefresh<T>(promise: Promise<T>): Promise<T> {
  const tracked = promise.finally(() => {
    if (inFlight === guard) {
      inFlight = null;
    }
  });
  const guard: Promise<unknown> = tracked.catch(() => undefined);
  inFlight = guard;
  return tracked;
}

export async function waitForRefresh(): Promise<void> {
  if (inFlight) {
    await inFlight;
  }
}
