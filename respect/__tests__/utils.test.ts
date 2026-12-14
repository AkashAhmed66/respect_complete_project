import { formatApiDate, isPast } from '../src/utils/date';
import { getYouTubeVideoId } from '../src/utils/youtube';

describe('formatApiDate', () => {
  it('shows ISO timestamps as `YYYY-MM-DD HH:mm:ss` without the offset', () => {
    expect(formatApiDate('2026-09-24T17:31:44+06:00')).toBe(
      '2026-09-24 17:31:44',
    );
  });

  it('leaves legacy dates alone and handles empty values', () => {
    expect(formatApiDate('2026-09-24 17:31:44')).toBe('2026-09-24 17:31:44');
    expect(formatApiDate(null)).toBe('');
    expect(formatApiDate(undefined)).toBe('');
  });
});

describe('isPast', () => {
  const now = Date.parse('2026-12-14T12:00:00+00:00');

  it('compares against the given time, honouring the offset', () => {
    expect(isPast('2026-12-14T11:59:59+00:00', now)).toBe(true);
    expect(isPast('2026-12-14T12:00:01+00:00', now)).toBe(false);
    expect(isPast('2026-12-14T17:59:59+06:00', now)).toBe(true);
  });

  it('never reports missing or unreadable dates as passed', () => {
    expect(isPast(null, now)).toBe(false);
    expect(isPast('garbage', now)).toBe(false);
  });
});

describe('getYouTubeVideoId', () => {
  it.each([
    ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
    ['https://youtu.be/dQw4w9WgXcQ?t=10', 'dQw4w9WgXcQ'],
    ['https://www.youtube.com/embed/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
    ['https://www.youtube.com/shorts/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
  ])('extracts the id from %s', (url, id) => {
    expect(getYouTubeVideoId(url)).toBe(id);
  });

  it('returns null for non-YouTube or empty input', () => {
    expect(getYouTubeVideoId('https://example.com/video')).toBeNull();
    expect(getYouTubeVideoId('')).toBeNull();
    expect(getYouTubeVideoId(null)).toBeNull();
  });
});
