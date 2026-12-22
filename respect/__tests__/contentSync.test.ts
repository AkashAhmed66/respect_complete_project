import { contentApi, ticketsApi } from '../src/api';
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

beforeEach(() => {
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
afterEach(() => jest.useRealTimers());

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

  it('refreshes every list when the app comes back to the foreground', async () => {
    await syncContent({ reason: 'resume' });
    all().forEach(fn => expect(fn).toHaveBeenCalledTimes(1));
  });

  it('refreshes every list for a push that names no known screen', async () => {
    await syncContent({ reason: 'foreground' });
    all().forEach(fn => expect(fn).toHaveBeenCalledTimes(1));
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
    (contentApi.fetchTips as jest.Mock).mockRejectedValue(new Error('down'));
    await expect(syncContent({ reason: 'resume' })).resolves.toBeUndefined();
    expect(contentApi.fetchSurveys).toHaveBeenCalledTimes(1);
  });
});
