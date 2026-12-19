import { PUSH_SYNC_DELAYS_MS, retryUntil } from '../src/utils/retryUntil';

const noSleep = () => Promise.resolve();

describe('retryUntil', () => {
  it('stops at the first attempt that succeeds', async () => {
    const attempt = jest
      .fn()
      .mockResolvedValueOnce(false)
      .mockResolvedValue(true);
    const ok = await retryUntil(attempt, { sleep: noSleep });
    expect(ok).toBe(true);
    expect(attempt).toHaveBeenCalledTimes(2);
  });

  it('gives up after the last delay and reports false', async () => {
    const attempt = jest.fn().mockResolvedValue(false);
    const ok = await retryUntil(attempt, { sleep: noSleep });
    expect(ok).toBe(false);
    expect(attempt).toHaveBeenCalledTimes(PUSH_SYNC_DELAYS_MS.length);
  });

  it('waits the configured delay before each attempt, skipping a zero delay', async () => {
    const sleep = jest.fn((_ms: number) => noSleep());
    await retryUntil(async () => false, { delays: [0, 100, 250], sleep });
    expect(sleep.mock.calls.map(c => c[0])).toEqual([100, 250]);
  });

  it('treats a throwing attempt as "not yet" and tries again', async () => {
    const attempt = jest
      .fn()
      .mockRejectedValueOnce(new Error('offline'))
      .mockResolvedValue(true);
    expect(await retryUntil(attempt, { sleep: noSleep })).toBe(true);
    expect(attempt).toHaveBeenCalledTimes(2);
  });

  it('stops without attempting once cancelled', async () => {
    let stop = false;
    const attempt = jest.fn(async () => {
      stop = true; // a newer run takes over after the first attempt
      return false;
    });
    const ok = await retryUntil(attempt, {
      sleep: noSleep,
      cancelled: () => stop,
    });
    expect(ok).toBe(false);
    expect(attempt).toHaveBeenCalledTimes(1);
  });
});
