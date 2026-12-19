/**
 * "Try again until it shows up" for data that a push notification says is already on the server.
 *
 * A push can reach the phone before the API serves the new data (a cache, a replica, a slow write), so one refetch is
 * not enough. `attempt` is run, waiting `delays[i]` ms before attempt i, until it reports success, the delays run
 * out, or `cancelled()` says a newer run took over. The delays are bounded on purpose: content that is legitimately
 * not visible yet (scheduled for later) must not make the app poll forever.
 */
export const PUSH_SYNC_DELAYS_MS = [0, 1500, 2500, 4000, 6000] as const;

export interface RetryOptions {
  /** Wait before each attempt, in ms; one attempt per entry. */
  delays?: readonly number[];
  /** Checked before and after every wait; true stops the run. */
  cancelled?: () => boolean;
  /** Replaceable for tests. */
  sleep?: (ms: number) => Promise<void>;
}

const realSleep = (ms: number) =>
  new Promise<void>(resolve => setTimeout(resolve, ms));

/** Resolves true when an attempt succeeded, false when the attempts ran out or the run was cancelled. */
export async function retryUntil(
  attempt: (index: number) => Promise<boolean>,
  {
    delays = PUSH_SYNC_DELAYS_MS,
    cancelled = () => false,
    sleep = realSleep,
  }: RetryOptions = {},
): Promise<boolean> {
  for (let index = 0; index < delays.length; index++) {
    if (delays[index] > 0) {
      await sleep(delays[index]);
    }
    if (cancelled()) {
      return false;
    }
    let done = false;
    try {
      done = await attempt(index);
    } catch {
      done = false; // a failed attempt is just tried again
    }
    if (done) {
      return true;
    }
  }
  return false;
}
