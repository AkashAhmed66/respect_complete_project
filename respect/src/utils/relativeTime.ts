/** How to describe a date to a person: today, yesterday, "3 days ago", or the plain date. */
export type RelativeTime =
  | { kind: 'today' }
  | { kind: 'yesterday' }
  | { kind: 'daysAgo'; count: number }
  | { kind: 'date'; date: Date };

const DAY_MS = 24 * 60 * 60 * 1000;

function startOfDay(date: Date): number {
  return new Date(
    date.getFullYear(),
    date.getMonth(),
    date.getDate(),
  ).getTime();
}

/** `value` may be an ISO string, a `YYYY-MM-DD HH:mm:ss` string or a Date; null when it cannot be read. */
export function describeRelativeTime(
  value: string | Date | null | undefined,
  now: Date = new Date(),
): RelativeTime | null {
  if (!value) {
    return null;
  }
  const date =
    value instanceof Date ? value : new Date(String(value).replace(' ', 'T'));
  if (Number.isNaN(date.getTime())) {
    return null;
  }

  const days = Math.round((startOfDay(now) - startOfDay(date)) / DAY_MS);
  if (days <= 0) {
    return { kind: 'today' };
  }
  if (days === 1) {
    return { kind: 'yesterday' };
  }
  if (days < 7) {
    return { kind: 'daysAgo', count: days };
  }
  return { kind: 'date', date };
}
