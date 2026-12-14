import React from 'react';
import ReactTestRenderer, { act } from 'react-test-renderer';
import { useFeed } from '../src/hooks/useFeed';
import type { FeedBase, Page } from '../src/types/models';

// The real AuthContext keeps the user object referentially stable; the mock must too.
jest.mock('../src/context/AuthContext', () => {
  const value = { user: { id: 7, factoryId: 33, department: 'Production' } };
  return { useAuth: () => value };
});

type Item = FeedBase & { title: string };

const item = (id: number, seen = false): Item => ({
  id,
  title: `item ${id}`,
  seen,
});

type Feed = ReturnType<typeof useFeed<Item>>;

/** A fake server: `pages` is keyed by cursor (`null` = first page). */
function server(pages: Record<string, Page<Item>>) {
  return jest.fn(async (cursor: string | null) => {
    const page = pages[cursor ?? 'first'];
    if (!page) {
      throw new Error(`no page for ${cursor}`);
    }
    return page;
  });
}

async function renderFeed(
  fetchPage: (cursor: string | null) => Promise<Page<Item>>,
) {
  let latest!: Feed;
  function Probe() {
    latest = useFeed<Item>({ fetchPage });
    return null;
  }
  await act(async () => {
    ReactTestRenderer.create(<Probe />);
  });
  return { get: () => latest };
}

describe('useFeed', () => {
  it('loads the first page as the server returns it (order and seen flags kept)', async () => {
    const fetchPage = server({
      first: { items: [item(3), item(2, true), item(1)], nextCursor: null },
    });
    const { get } = await renderFeed(fetchPage);

    expect(fetchPage).toHaveBeenCalledWith(null);
    expect(get().status).toBe('ready');
    expect(get().items.map(i => i.id)).toEqual([3, 2, 1]);
    expect(get().items.find(i => i.id === 2)?.seen).toBe(true);
    expect(get().items.find(i => i.id === 1)?.seen).toBe(false);
    expect(get().hasMore).toBe(false);
  });

  it('reports an empty, ready feed when the server returns nothing', async () => {
    const { get } = await renderFeed(
      server({ first: { items: [], nextCursor: null } }),
    );
    expect(get().status).toBe('ready');
    expect(get().items).toEqual([]);
  });

  it('appends the next page on loadMore and follows the cursor', async () => {
    const fetchPage = server({
      first: { items: [item(5), item(4)], nextCursor: 'c2' },
      c2: { items: [item(3), item(2)], nextCursor: 'c3' },
      c3: { items: [item(1)], nextCursor: null },
    });
    const { get } = await renderFeed(fetchPage);
    expect(get().hasMore).toBe(true);

    await act(async () => get().loadMore());
    expect(fetchPage).toHaveBeenLastCalledWith('c2');
    expect(get().items.map(i => i.id)).toEqual([5, 4, 3, 2]);
    expect(get().hasMore).toBe(true);

    await act(async () => get().loadMore());
    expect(fetchPage).toHaveBeenLastCalledWith('c3');
    expect(get().items.map(i => i.id)).toEqual([5, 4, 3, 2, 1]);
  });

  it('stops when there is no next cursor (has_more false)', async () => {
    const fetchPage = server({ first: { items: [item(1)], nextCursor: null } });
    const { get } = await renderFeed(fetchPage);

    await act(async () => get().loadMore());
    await act(async () => get().loadMore());
    expect(fetchPage).toHaveBeenCalledTimes(1);
    expect(get().hasMore).toBe(false);
  });

  it('ignores duplicates when the list shifted between pages', async () => {
    const fetchPage = server({
      first: { items: [item(3), item(2)], nextCursor: 'c2' },
      c2: { items: [item(2), item(1)], nextCursor: null },
    });
    const { get } = await renderFeed(fetchPage);
    await act(async () => get().loadMore());
    expect(get().items.map(i => i.id)).toEqual([3, 2, 1]);
  });

  it('refresh resets to the first page and the first cursor', async () => {
    const pages: Record<string, Page<Item>> = {
      first: { items: [item(4), item(3)], nextCursor: 'c2' },
      c2: { items: [item(2), item(1)], nextCursor: null },
    };
    const fetchPage = server(pages);
    const { get } = await renderFeed(fetchPage);
    await act(async () => get().loadMore());
    expect(get().items).toHaveLength(4);

    pages.first = { items: [item(5), item(4)], nextCursor: 'c2' };
    await act(async () => get().refresh());
    expect(fetchPage).toHaveBeenLastCalledWith(null);
    expect(get().items.map(i => i.id)).toEqual([5, 4]);
    expect(get().hasMore).toBe(true);

    await act(async () => get().loadMore());
    expect(get().items.map(i => i.id)).toEqual([5, 4, 2, 1]);
  });

  it('shows the error state when the first load fails and recovers on retry', async () => {
    let fail = true;
    const fetchPage = jest.fn(async () => {
      if (fail) {
        throw new Error('offline');
      }
      return { items: [item(1)], nextCursor: null };
    });
    const { get } = await renderFeed(fetchPage);
    expect(get().status).toBe('error');

    fail = false;
    await act(async () => get().retry());
    expect(get().status).toBe('ready');
    expect(get().items).toHaveLength(1);
  });

  it('keeps the list when a later refresh fails', async () => {
    let fail = false;
    const fetchPage = jest.fn(async () => {
      if (fail) {
        throw new Error('offline');
      }
      return { items: [item(1)], nextCursor: null };
    });
    const { get } = await renderFeed(fetchPage);
    fail = true;
    await act(async () => get().refresh());
    expect(get().status).toBe('ready');
    expect(get().items).toHaveLength(1);
  });

  it('marks an item seen locally', async () => {
    const { get } = await renderFeed(
      server({ first: { items: [item(1)], nextCursor: null } }),
    );
    await act(async () => get().markSeen(1));
    expect(get().items[0].seen).toBe(true);
  });
});
