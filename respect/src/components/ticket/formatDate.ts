import { describeRelativeTime } from '../../utils/relativeTime';

type Translate = (key: string, options?: Record<string, unknown>) => string;

/** Parse a server timestamp (ISO or `YYYY-MM-DD HH:mm:ss`); null when it cannot be read. */
export function parseTimestamp(value: string | null | undefined): Date | null {
  if (!value) {
    return null;
  }
  const date = new Date(value.includes('T') ? value : value.replace(' ', 'T'));
  return Number.isNaN(date.getTime()) ? null : date;
}

/** "Today", "Yesterday", "3 days ago" or the plain date; empty when the value cannot be read. */
export function formatWhen(
  value: string | null | undefined,
  t: Translate,
  language: string,
  now: Date = new Date(),
): string {
  const relative = describeRelativeTime(value, now);
  if (!relative) {
    return '';
  }
  switch (relative.kind) {
    case 'today':
      return t('today');
    case 'yesterday':
      return t('yesterday');
    case 'daysAgo':
      return t('daysAgo', { count: relative.count });
    default:
      return relative.date.toLocaleDateString(language, {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
      });
  }
}

/** Clock time of a server timestamp, e.g. "14:05"; empty when it cannot be read. */
export function formatTime(
  value: string | null | undefined,
  language: string,
): string {
  const date = parseTimestamp(value);
  return date
    ? date.toLocaleTimeString(language, { hour: '2-digit', minute: '2-digit' })
    : '';
}
