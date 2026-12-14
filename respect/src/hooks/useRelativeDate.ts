import { useTranslation } from 'react-i18next';
import { describeRelativeTime } from '../utils/relativeTime';

/** "Today", "3 days ago" or the plain date in the app language; undefined when unreadable. */
export function useRelativeDate(date: string | undefined): string | undefined {
  const { t, i18n } = useTranslation();
  const relative = describeRelativeTime(date);
  if (!relative) {
    return undefined;
  }
  switch (relative.kind) {
    case 'today':
      return t('today');
    case 'yesterday':
      return t('yesterday');
    case 'daysAgo':
      return t('daysAgo', { count: relative.count });
    default:
      return relative.date.toLocaleDateString(i18n.language, {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
      });
  }
}
