/** Allowed by the API: `[A-Za-z0-9._:-]{8,100}`. */
export const IDEMPOTENCY_KEY_PATTERN = /^[A-Za-z0-9._:-]{8,100}$/;

let counter = 0;

const randomPart = (): string =>
  Math.random().toString(36).slice(2, 12).padEnd(10, '0');

/** A fresh key for one user action: time + counter + random, e.g. `lq3f9x2-1-k2j4h5g6f7`. */
export function newIdempotencyKey(): string {
  counter = (counter + 1) % 1_000_000;
  return `${Date.now().toString(36)}-${counter.toString(
    36,
  )}-${randomPart()}${randomPart()}`;
}

/**
 * Holds the key of ONE pending user action. While the action is pending or failed, `get` keeps
 * returning the same key (so a retry is de-duplicated by the server); `reset` after a success.
 * The key also changes when the payload `fingerprint` changes, so an edited retry is a new action.
 */
export interface ActionKey {
  get: (fingerprint?: string) => string;
  reset: () => void;
}

export function createActionKey(): ActionKey {
  let key: string | null = null;
  let current = '';
  return {
    get(fingerprint = '') {
      if (key === null || fingerprint !== current) {
        key = newIdempotencyKey();
        current = fingerprint;
      }
      return key;
    },
    reset() {
      key = null;
      current = '';
    },
  };
}

/** Request config carrying the header; empty when there is no key. */
export function idempotencyHeaders(key?: string): {
  headers?: Record<string, string>;
} {
  return key ? { headers: { 'Idempotency-Key': key } } : {};
}
