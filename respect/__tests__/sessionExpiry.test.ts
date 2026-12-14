import { REFRESH_WINDOW_MS, sessionAction } from '../src/storage/sessionExpiry';

const NOW = Date.parse('2026-12-14T12:00:00+00:00');
const at = (offsetMs: number) => new Date(NOW + offsetMs).toISOString();
const DAY = 24 * 60 * 60 * 1000;

describe('sessionAction', () => {
  it('keeps a token with plenty of life left', () => {
    expect(sessionAction(at(60 * DAY), NOW)).toBe('keep');
    expect(sessionAction(at(REFRESH_WINDOW_MS + 1000), NOW)).toBe('keep');
  });

  it('refreshes when less than 14 days remain', () => {
    expect(sessionAction(at(REFRESH_WINDOW_MS - 1000), NOW)).toBe('refresh');
    expect(sessionAction(at(1000), NOW)).toBe('refresh');
  });

  it('treats expired, missing or unreadable expiry as expired', () => {
    expect(sessionAction(at(-1000), NOW)).toBe('expired');
    expect(sessionAction(at(0), NOW)).toBe('expired');
    expect(sessionAction(null, NOW)).toBe('expired');
    expect(sessionAction(undefined, NOW)).toBe('expired');
    expect(sessionAction('not a date', NOW)).toBe('expired');
  });
});
