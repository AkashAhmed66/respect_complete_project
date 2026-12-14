/**
 * Show an API timestamp (`2026-09-24T17:31:44+06:00`, or the legacy `2026-09-24 17:31:44`) as
 * `YYYY-MM-DD HH:mm:ss` in the time zone the server used (the offset is dropped, not converted).
 */
export function formatApiDate(value: string | null | undefined): string {
  if (!value) {
    return '';
  }
  return value.length >= 19 ? value.slice(0, 19).replace('T', ' ') : value;
}

/** Has this timestamp passed? Unparseable or missing values count as "not passed". */
export function isPast(
  value: string | null | undefined,
  now: number = Date.now(),
): boolean {
  if (!value) {
    return false;
  }
  const time = Date.parse(
    value.includes('T') ? value : value.replace(' ', 'T'),
  );
  return !Number.isNaN(time) && time < now;
}
