import { contentApi, ticketsApi } from '../src/api';
import { pageKey, save, setCacheScope } from '../src/cache/contentCache';
import { syncContent } from '../src/services/contentSync';

const mockFetch = (name: string, ids: number[]) =>
  jest.fn(async () => ({
    items: ids.map(id => ({ id })),
    nextCursor: null,
    name,
  }));

jest.mock('../src/api', () => ({
  contentApi: {
    fetchNotices: jest.fn(),
    fetchTips: jest.fn(),
    fetchTrainings: jest.fn(),
    fetchSurveys: jest.fn(),
    fetchHappiness: jest.fn(),
  },
  ticketsApi: { fetchTickets: jest.fn() },
}));

const all = () => [
  contentApi.fetchNotices,
  contentApi.fetchTips,
  contentApi.fetchTrainings,
  contentApi.fetchSurveys,
  contentApi.fetchHappiness,
  ticketsApi.fetchTickets,
];

const PATHS = [
  '/notices',
  '/tips',
  '/trainings',
  '/surveys',
  '/happiness-surveys',
  '/tickets',
];

/** Each list was opened in this session, a while ago. */
function openedAMinuteAgo() {
  PATHS.forEach(path => save(pageKey(path), { items: [], nextCursor: null }));
  const now = Date.now();
  return jest.spyOn(Date, 'now').mockReturnValue(now + 120_000);
}

beforeEach(() => {
  setCacheScope(null);
  setCacheScope(1);
  jest.useFakeTimers();
  all().forEach(fn => (fn as jest.Mock).mockReset());
  (contentApi.fetchNotices as jest.Mock).mockImplementation(
    mockFetch('notices', [9, 8]),
  );
  (contentApi.fetchTips as jest.Mock).mockImplementation(
    mockFetch('tips', [1]),
  );
  (contentApi.fetchTrainings as jest.Mock).mockImplementation(
    mockFetch('trainings', [1]),
  );
  (contentApi.fetchSurveys as jest.Mock).mockImplementation(
    mockFetch('surveys', [1]),
  );
  (contentApi.fetchHappiness as jest.Mock).mockImplementation(
    mockFetch('happiness', [1]),
  );
  (ticketsApi.fetchTickets as jest.Mock).mockImplementation(
    mockFetch('tickets', [1]),
  );
});
afterEach(() => {
  jest.restoreAllMocks();
  jest.useRealTimers();
});

describe('syncContent', () => {
  it('refreshes only the list a push is about', async () => {
    await syncContent({
      reason: 'foreground',
      screen: 'ViewNoticeScreen',
      item: { id: 9 },
    });
    expect(contentApi.fetchNotices).toHaveBeenCalledTimes(1);
    expect(contentApi.fetchTips).not.toHaveBeenCalled();
    expect(ticketsApi.fetchTickets).not.toHaveBeenCalled();
  });

  it('refreshes the lists that were opened and have gone stale when the app comes back', async () => {
    openedAMinuteAgo();
    await syncContent({ reason: 'resume' });
    all().forEach(fn => expect(fn).toHaveBeenCalledTimes(1));
  });

  it('leaves a list alone when its copy is only seconds old', async () => {
    PATHS.forEach(path => save(pageKey(path), { items: [], nextCursor: null }));
    await syncContent({ reason: 'resume' });
    all().forEach(fn => expect(fn).not.toHaveBeenCalled());
  });

  it('leaves a list nobody has opened alone (it is fetched when it is opened)', async () => {
    await syncContent({ reason: 'resume' });
    all().forEach(fn => expect(fn).not.toHaveBeenCalled());
  });

  it('refreshes the opened, stale lists for a push that names no known screen', async () => {
    openedAMinuteAgo();
    await syncContent({ reason: 'foreground' });
    all().forEach(fn => expect(fn).toHaveBeenCalledTimes(1));
  });

  it('a second push about the same list takes over from one still waiting', async () => {
    (contentApi.fetchNotices as jest.Mock).mockImplementation(
      mockFetch('notices', [1]), // never contains the pushed item
    );
    const first = syncContent({
      reason: 'foreground',
      screen: 'ViewNoticeScreen',
      item: { id: 50 },
    });
    await Promise.resolve();
    (contentApi.fetchNotices as jest.Mock).mockImplementation(
      mockFetch('notices', [51]),
    );
    const second = syncContent({
      reason: 'foreground',
      screen: 'ViewNoticeScreen',
      item: { id: 51 },
    });
    await jest.runAllTimersAsync();
    await Promise.all([first, second]);
    // The first run stopped trying once the second began; the second found its item.
    expect(
      (contentApi.fetchNotices as jest.Mock).mock.calls.length,
    ).toBeLessThanOrEqual(3);
  });

  it('asks again until the pushed item has shown up on the server', async () => {
    (contentApi.fetchNotices as jest.Mock)
      .mockImplementationOnce(mockFetch('notices', [8]))
      .mockImplementation(mockFetch('notices', [9, 8]));
    const done = syncContent({
      reason: 'foreground',
      screen: 'ViewNoticeScreen',
      item: { id: 9 },
    });
    await jest.runAllTimersAsync();
    await done;
    expect(contentApi.fetchNotices).toHaveBeenCalledTimes(2);
  });

  it('survives a failing list while refreshing all of them', async () => {
    openedAMinuteAgo();
    (contentApi.fetchTips as jest.Mock).mockRejectedValue(new Error('down'));
    await expect(syncContent({ reason: 'resume' })).resolves.toBeUndefined();
    expect(contentApi.fetchSurveys).toHaveBeenCalledTimes(1);
  });
});
