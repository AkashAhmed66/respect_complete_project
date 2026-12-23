import AsyncStorage from '@react-native-async-storage/async-storage';

/**
 * The app's saved copy of what the server last said, so a screen opens at once (and still opens without a
 * connection) while a fresh copy is fetched behind it.
 *
 * Two layers: a map in memory (read synchronously, so there is no loading flash when a screen is revisited) and
 * AsyncStorage (survives closing the app). Everything is kept per signed-in person, and wiped on sign-out.
 */
const VERSION = 'v1';
const PREFIX = `cache.${VERSION}.`;
/** A saved copy older than this is dropped instead of shown. */
export const MAX_AGE_MS = 14 * 24 * 60 * 60 * 1000;
/** A saved copy younger than this counts as fresh (the screen can skip fetching on a quick return). */
export const FRESH_MS = 60 * 1000;

export interface CacheEntry<T> {
  value: T;
  /** When it was saved (ms since 1970). */
  savedAt: number;
}

let scope: string | null = null;
const memory = new Map<string, CacheEntry<unknown>>();
const inFlight = new Map<string, Promise<unknown>>();
/** The answer of the last finished `shared` request per key, kept for a few seconds. */
const recent = new Map<string, { at: number; value: unknown }>();
const listeners = new Map<string, Set<(value: unknown) => void>>();

function storageKey(key: string): string {
  return `${PREFIX}${scope}.${key}`;
}

/** Whose copies these are. `null` (signed out) turns the cache off and forgets what is in memory. */
export function setCacheScope(id: string | number | null): void {
  const next = id === null ? null : String(id);
  if (next === scope) {
    return;
  }
  scope = next;
  memory.clear();
  inFlight.clear();
  recent.clear();
}

export function getCacheScope(): string | null {
  return scope;
}

/** What is already in memory for `key`, without waiting. */
export function peek<T>(key: string): CacheEntry<T> | undefined {
  if (scope === null) {
    return undefined;
  }
  const entry = memory.get(key) as CacheEntry<T> | undefined;
  if (entry && Date.now() - entry.savedAt > MAX_AGE_MS) {
    memory.delete(key);
    return undefined;
  }
  return entry;
}

/** The saved copy of `key`: from memory, else from the device. */
export async function load<T>(key: string): Promise<CacheEntry<T> | undefined> {
  const inMemory = peek<T>(key);
  if (inMemory || scope === null) {
    return inMemory;
  }
  const mine = scope;
  try {
    const raw = await AsyncStorage.getItem(storageKey(key));
    if (!raw || mine !== scope) {
      return undefined;
    }
    const entry = JSON.parse(raw) as CacheEntry<T>;
    if (
      typeof entry?.savedAt !== 'number' ||
      Date.now() - entry.savedAt > MAX_AGE_MS
    ) {
      AsyncStorage.removeItem(storageKey(key)).catch(() => undefined);
      return undefined;
    }
    // Something fresher may have been saved while the disk was read.
    return peek<T>(key) ?? (memory.set(key, entry), entry);
  } catch {
    return undefined;
  }
}

/** Keep `value` as the latest copy of `key` (memory now, the device in the background). */
export function save<T>(key: string, value: T): void {
  if (scope === null) {
    return;
  }
  const entry: CacheEntry<T> = { value, savedAt: Date.now() };
  memory.set(key, entry);
  AsyncStorage.setItem(storageKey(key), JSON.stringify(entry)).catch(
    () => undefined,
  );
  notify(key, value);
}

function notify(key: string, value: unknown): void {
  listeners.get(key)?.forEach(listener => listener(value));
}

/**
 * Be told whenever the saved copy of `key` changes (a fetch from anywhere: a screen, Home, a push). Screens use
 * this instead of fetching again themselves. Returns the function that stops listening.
 */
export function subscribe<T>(
  key: string,
  listener: (value: T) => void,
): () => void {
  const set = listeners.get(key) ?? new Set();
  const wrapped = listener as (value: unknown) => void;
  set.add(wrapped);
  listeners.set(key, set);
  return () => {
    set.delete(wrapped);
  };
}

/** Change the saved copy in place (for example, mark an item seen) without touching when it was saved. */
export function patch<T>(key: string, change: (value: T) => T): void {
  const entry = peek<T>(key);
  if (!entry || scope === null) {
    return;
  }
  const next: CacheEntry<T> = {
    value: change(entry.value),
    savedAt: entry.savedAt,
  };
  memory.set(key, next);
  AsyncStorage.setItem(storageKey(key), JSON.stringify(next)).catch(
    () => undefined,
  );
  notify(key, next.value);
}

export function isFresh(entry: CacheEntry<unknown>, maxAgeMs = FRESH_MS) {
  return Date.now() - entry.savedAt <= maxAgeMs;
}

/** Forget everything (sign-out). Never rejects. */
export async function clearCache(): Promise<void> {
  memory.clear();
  inFlight.clear();
  recent.clear();
  try {
    const keys = await AsyncStorage.getAllKeys();
    const ours = keys.filter(key => key.startsWith(PREFIX));
    if (ours.length > 0) {
      await AsyncStorage.multiRemove(ours);
    }
  } catch {
    // Nothing more to do: the memory copy is gone and the next sign-in uses its own scope.
  }
}

/**
 * One request per `key` at a time: asking again while one is running returns the same promise. A push, Home
 * and the list screen all want the same first page, and should cost one request.
 *
 * With `ttlMs`, an answer that finished less than that long ago is returned again instead of asking the server
 * once more (screens that open one after another). `forget(key)` makes the next call ask for real.
 */
export function shared<T>(
  key: string,
  run: () => Promise<T>,
  ttlMs = 0,
): Promise<T> {
  if (ttlMs > 0) {
    const last = recent.get(key);
    if (last && Date.now() - last.at < ttlMs) {
      return Promise.resolve(last.value as T);
    }
  }
  const running = inFlight.get(key) as Promise<T> | undefined;
  if (running) {
    return running;
  }
  const promise = run()
    .then(value => {
      if (ttlMs > 0) {
        recent.set(key, { at: Date.now(), value });
      }
      return value;
    })
    .finally(() => {
      if (inFlight.get(key) === promise) {
        inFlight.delete(key);
      }
    });
  inFlight.set(key, promise);
  return promise;
}

/** The next `shared` call for `key` asks the server again (a pull to refresh, or a retry after a push). */
export function forget(key: string): void {
  recent.delete(key);
}

/** The key a first page of `path` is saved under (`perPage` for the short pages Home asks for). */
export function pageKey(path: string, perPage?: number): string {
  return `page:${path}:${perPage ?? 'default'}`;
}
