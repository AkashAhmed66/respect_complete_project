import type { FeedBase, TipCategory } from '../../types/models';

/** How many items in the list have not been opened yet. */
export function countUnread(items: readonly FeedBase[]): number {
  return items.filter(item => !item.seen).length;
}

/** Dashboard category ids; unknown ids have no label and are hidden. */
const CATEGORY_KEYS: Record<number, string> = {
  1: 'categoryFinancialLiteracy',
  2: 'categoryHealthWellBeing',
  3: 'categoryWorkplaceSafety',
  4: 'categoryPeopleDevelopment',
  5: 'Others',
};

/** The translation key for a tip's category, or undefined when there is none to show. */
export function tipCategoryKey(
  category: TipCategory | null | undefined,
): string | undefined {
  return category ? CATEGORY_KEYS[category.id] : undefined;
}
