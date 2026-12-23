import AsyncStorage from '@react-native-async-storage/async-storage';
import {
  MAX_AGE_MS,
  clearCache,
  load,
  pageKey,
  patch,
  peek,
  save,
  setCacheScope,
  shared,
} from '../src/cache/contentCache';

beforeEach(async () => {
  await AsyncStorage.clear();
  setCacheScope(null);
  setCacheScope(1);
});

describe('contentCache', () => {
  it('keeps nothing while nobody is signed in', async () => {
    setCacheScope(null);
    save('k', { a: 1 });
    expect(peek('k')).toBeUndefined();
    expect(await load('k')).toBeUndefined();
  });

  it('returns what was saved, at once from memory', () => {
    save('k', { a: 1 });
    expect(peek<{ a: number }>('k')?.value).toEqual({ a: 1 });
  });

  it('reads the copy saved on the device after memory is gone (the app was reopened)', async () => {
    save('k', { a: 1 });
    await new Promise<void>(resolve => setImmediate(resolve));
    setCacheScope(null);
    setCacheScope(1); // a fresh start: memory is empty
    expect(peek('k')).toBeUndefined();
    expect((await load<{ a: number }>('k'))?.value).toEqual({ a: 1 });
    expect(peek('k')).toBeDefined(); // and it is in memory from now on
  });

  it('keeps each person’s copies apart', async () => {
    save('k', 'mine');
    await new Promise<void>(resolve => setImmediate(resolve));
    setCacheScope(2);
    expect(await load('k')).toBeUndefined();
  });

  it('drops a copy older than the limit', async () => {
    save('k', 'old');
    const now = Date.now();
    const spy = jest
      .spyOn(Date, 'now')
      .mockReturnValue(now + MAX_AGE_MS + 1000);
    expect(peek('k')).toBeUndefined();
    spy.mockRestore();
  });

  it('changes a saved copy in place', () => {
    save('k', { n: 1 });
    patch<{ n: number }>('k', v => ({ n: v.n + 1 }));
    expect(peek<{ n: number }>('k')?.value.n).toBe(2);
  });

  it('forgets everything on sign-out', async () => {
    save('k', 1);
    await new Promise<void>(resolve => setImmediate(resolve));
    await clearCache();
    expect(peek('k')).toBeUndefined();
    setCacheScope(null);
    setCacheScope(1);
    expect(await load('k')).toBeUndefined();
  });

  it('runs one request at a time per key', async () => {
    let calls = 0;
    const run = async () => {
      calls += 1;
      return calls;
    };
    const [a, b] = await Promise.all([shared('p', run), shared('p', run)]);
    expect(a).toBe(b);
    expect(calls).toBe(1);
    await shared('p', run);
    expect(calls).toBe(2);
  });

  it('names a page key by path and page size', () => {
    expect(pageKey('/notices')).not.toBe(pageKey('/notices', 3));
    expect(pageKey('/notices', 3)).toBe(pageKey('/notices', 3));
  });
});
