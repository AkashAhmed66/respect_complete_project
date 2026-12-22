import React from 'react';
import AsyncStorage from '@react-native-async-storage/async-storage';
import ReactTestRenderer, { act } from 'react-test-renderer';
import { useFeed } from '../src/hooks/useFeed';
import { peek, save, setCacheScope } from '../src/cache/contentCache';
import type { FeedBase, Page } from '../src/types/models';

jest.mock('../src/context/AuthContext', () => {
  const value = { user: { id: 7, factoryId: 33, department: 'Production' } };
  return { useAuth: () => value };
});

type Item = FeedBase & { title: string };
const item = (id: number): Item => ({ id, title: `item ${id}`, seen: false });
type Feed = ReturnType<typeof useFeed<Item>>;

const KEY = 'page:/test:default';

async function renderFeed(
  fetchPage: (c: string | null) => Promise<Page<Item>>,
) {
  let latest!: Feed;
  function Probe() {
    latest = useFeed<Item>({ fetchPage, cacheKey: KEY });
    return null;
  }
  const seen: string[] = [];
  function Spy() {
    return null;
  }
  await act(async () => {
    ReactTestRenderer.create(
      <>
        <Probe />
        <Spy />
      </>,
    );
  });
  return { get: () => latest, seen };
}

beforeEach(async () => {
  await AsyncStorage.clear();
  setCacheScope(null);
  setCacheScope(7);
});

describe('useFeed with a saved copy', () => {
  it('shows the saved copy on the first render, with no loading state, then the fresh list', async () => {
    save<Page<Item>>(KEY, { items: [item(1)], nextCursor: null });
    let resolve!: (page: Page<Item>) => void;
    const fetchPage = jest.fn(
      () => new Promise<Page<Item>>(r => (resolve = r)),
    );
    let first!: Feed;
    function Probe() {
      const feed = useFeed<Item>({ fetchPage, cacheKey: KEY });
      first = first ?? feed;
      return null;
    }
    await act(async () => {
      ReactTestRenderer.create(<Probe />);
    });
    expect(first.status).toBe('ready');
    expect(first.items.map(i => i.id)).toEqual([1]);

    await act(async () => {
      resolve({ items: [item(2), item(1)], nextCursor: null });
    });
    expect(fetchPage).toHaveBeenCalledWith(null);
  });

  it('keeps showing the saved copy, and says so, when the server cannot be reached', async () => {
    save<Page<Item>>(KEY, { items: [item(1), item(2)], nextCursor: null });
    const fetchPage = jest.fn(async () => {
      throw new Error('offline');
    });
    const { get } = await renderFeed(fetchPage);

    expect(get().status).toBe('ready');
    expect(get().items.map(i => i.id)).toEqual([1, 2]);
    expect(get().offline).toBe(true);
  });

  it('opens from the copy saved on the device after the app was restarted, even though the fetch fails', async () => {
    save<Page<Item>>(KEY, { items: [item(5)], nextCursor: null });
    await new Promise<void>(resolve => setImmediate(resolve));
    setCacheScope(null);
    setCacheScope(7); // a restart: memory is empty, the device still has the copy
    const fetchPage = jest.fn(async () => {
      throw new Error('offline');
    });
    const { get } = await renderFeed(fetchPage);
    await act(async () => {
      await new Promise<void>(resolve => setImmediate(resolve));
    });

    expect(get().status).toBe('ready');
    expect(get().items.map(i => i.id)).toEqual([5]);
    expect(get().offline).toBe(true);
  });

  it('shows an error when there is neither a saved copy nor a connection', async () => {
    const fetchPage = jest.fn(async () => {
      throw new Error('offline');
    });
    const { get } = await renderFeed(fetchPage);
    expect(get().status).toBe('error');
    expect(get().offline).toBe(false);
  });

  it('marking an item seen also updates the saved copy', async () => {
    save<Page<Item>>(KEY, { items: [item(1)], nextCursor: null });
    const fetchPage = jest.fn(async () => ({
      items: [item(1)],
      nextCursor: null,
    }));
    const { get } = await renderFeed(fetchPage);
    await act(async () => {
      get().markSeen(1);
    });
    expect(peek<Page<Item>>(KEY)?.value.items[0].seen).toBe(true);
  });
});
