/** Refresh the token when it expires in less than this (API contract: 14 days). */
export const REFRESH_WINDOW_MS = 14 * 24 * 60 * 60 * 1000;

/**
 * What to do with a stored session at app start:
 * - `keep`    the token is good for a long time;
 * - `refresh` it expires soon: rotate it (`POST /auth/refresh`, best effort);
 * - `expired` it has expired (or the expiry is unknown/unreadable): the user must sign in again.
 */
export type SessionAction = 'keep' | 'refresh' | 'expired';

export function sessionAction(
  expiresAt: string | null | undefined,
  now: number = Date.now(),
): SessionAction {
  if (!expiresAt) {
    return 'expired';
  }
  const expiry = Date.parse(expiresAt);
  if (Number.isNaN(expiry) || expiry <= now) {
    return 'expired';
  }
  return expiry - now < REFRESH_WINDOW_MS ? 'refresh' : 'keep';
}
