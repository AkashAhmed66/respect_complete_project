import {
  countUnread,
  tipCategoryKey,
} from '../src/components/content/contentHelpers';

describe('countUnread', () => {
  it('counts items that have not been seen', () => {
    expect(
      countUnread([{ id: 1, seen: false }, { id: 2, seen: true }, { id: 3 }]),
    ).toBe(2);
    expect(countUnread([])).toBe(0);
  });
});

describe('tipCategoryKey', () => {
  it('maps known category ids and hides unknown or missing ones', () => {
    expect(tipCategoryKey({ id: 1, name: 'x' })).toBe(
      'categoryFinancialLiteracy',
    );
    expect(tipCategoryKey({ id: 5, name: 'x' })).toBe('Others');
    expect(tipCategoryKey({ id: 99, name: 'x' })).toBeUndefined();
    expect(tipCategoryKey(null)).toBeUndefined();
  });
});
