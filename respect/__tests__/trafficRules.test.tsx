import React from 'react';
import ReactTestRenderer, { act } from 'react-test-renderer';
import {
  forget,
  save,
  setCacheScope,
  shared,
  subscribe,
} from '../src/cache/contentCache';
import {
  NotificationCountsProvider,
  useNotificationCounts,
} from '../src/context/NotificationCountsContext';
import { useMarkSeenOnOpen } from '../src/components/content/useMarkSeenOnOpen';

const mockFetchBadges = jest.fn();
const mockResetBadge = jest.fn();
const mockMarkSeen = jest.fn();

jest.mock('../src/api', () => ({
  badgesApi: {
    fetchBadges: (...args: unknown[]) => mockFetchBadges(...args),
    resetBadge: (...args: unknown[]) => mockResetBadge(...args),
  },
  seenApi: { markSeen: (...args: unknown[]) => mockMarkSeen(...args) },
}));
jest.mock('../src/context/AuthContext', () => {
  const value = { user: { id: 7 } };
  return { useAuth: () => value };
});

const counts = (over: Record<string, number> = {}) => ({
  notice: 0,
  tips: 0,
  quiz: 0,
  survey: 0,
  ticket: 0,
  training: 0,
  more: 0,
  ...over,
});

beforeEach(() => {
  jest.clearAllMocks();
  setCacheScope(null);
  setCacheScope(7);
});

describe('badge clearing', () => {
  async function mountCounts(initial = counts()) {
    mockFetchBadges.mockResolvedValue(initial);
    let latest!: ReturnType<typeof useNotificationCounts>;
    function Probe() {
      latest = useNotificationCounts();
      return null;
    }
    await act(async () => {
      ReactTestRenderer.create(
        <NotificationCountsProvider>
          <Probe />
        </NotificationCountsProvider>,
      );
    });
    mockFetchBadges.mockClear();
    return () => latest;
  }

  it('sends nothing when the badge is already 0', async () => {
    const get = await mountCounts(counts());
    await act(async () => {
      await get().flush('notice');
    });
    expect(mockResetBadge).not.toHaveBeenCalled();
    expect(mockFetchBadges).not.toHaveBeenCalled();
  });

  it('resets once and uses the counts the server answers with (no second request)', async () => {
    const get = await mountCounts(counts({ notice: 3, more: 1 }));
    mockResetBadge.mockResolvedValue(counts({ more: 1 }));
    await act(async () => {
      await get().flush('notice');
    });
    expect(mockResetBadge).toHaveBeenCalledTimes(1);
    expect(mockFetchBadges).not.toHaveBeenCalled();
    expect(get().counts.notice).toBe(0);
    expect(get().counts.more).toBe(1);
  });

  it('sends one reset when the tab and the screen both ask', async () => {
    const get = await mountCounts(counts({ tips: 2 }));
    mockResetBadge.mockResolvedValue(counts());
    await act(async () => {
      await Promise.all([get().flush('tips'), get().flush('tips')]);
    });
    expect(mockResetBadge).toHaveBeenCalledTimes(1);
  });

  it('reads the badges instead when an older server answers with nothing', async () => {
    const get = await mountCounts(counts({ quiz: 1 }));
    mockResetBadge.mockResolvedValue(undefined);
    mockFetchBadges.mockResolvedValue(counts());
    await act(async () => {
      await get().flush('quiz');
    });
    expect(mockFetchBadges).toHaveBeenCalledWith({ fresh: true });
    expect(get().counts.quiz).toBe(0);
  });

  it('skips a refresh when the badges were read a moment ago', async () => {
    const get = await mountCounts(counts());
    await act(async () => {
      await get().refresh({ maxAgeMs: 30_000 });
    });
    expect(mockFetchBadges).not.toHaveBeenCalled();
    await act(async () => {
      await get().refresh();
    });
    expect(mockFetchBadges).toHaveBeenCalledTimes(1);
  });
});

describe('marking items seen', () => {
  function mountSeen(alreadySeen?: boolean) {
    function Probe() {
      useMarkSeenOnOpen('notices', 5, alreadySeen);
      return null;
    }
    return act(async () => {
      ReactTestRenderer.create(<Probe />);
    });
  }

  it('reports an unread item once', async () => {
    mockMarkSeen.mockResolvedValue(undefined);
    await mountSeen(false);
    expect(mockMarkSeen).toHaveBeenCalledTimes(1);
  });

  it('reports an item opened from a push (no read flag) once', async () => {
    mockMarkSeen.mockResolvedValue(undefined);
    await mountSeen(undefined);
    expect(mockMarkSeen).toHaveBeenCalledTimes(1);
  });

  it('does not report an item that was already read', async () => {
    await mountSeen(true);
    expect(mockMarkSeen).not.toHaveBeenCalled();
  });
});

describe('cache helpers', () => {
  it('tells a subscriber when the saved copy changes, and stops when asked', () => {
    const seen: unknown[] = [];
    const stop = subscribe('k', value => seen.push(value));
    save('k', 1);
    save('k', 2);
    stop();
    save('k', 3);
    expect(seen).toEqual([1, 2]);
  });

  it('reuses an answer for a few seconds, and asks again after forget()', async () => {
    let calls = 0;
    const run = async () => ++calls;
    expect(await shared('t', run, 5000)).toBe(1);
    expect(await shared('t', run, 5000)).toBe(1);
    forget('t');
    expect(await shared('t', run, 5000)).toBe(2);
  });

  it('asks every time when no reuse window is given', async () => {
    let calls = 0;
    const run = async () => ++calls;
    await shared('u', run);
    await shared('u', run);
    expect(calls).toBe(2);
  });
});
