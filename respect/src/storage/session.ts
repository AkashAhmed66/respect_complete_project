import * as Keychain from 'react-native-keychain';
import AsyncStorage from '@react-native-async-storage/async-storage';
import type { User } from '../types/models';

/**
 * Session persistence.
 *
 * - The bearer token lives in the platform keystore (Android Keystore / iOS Keychain).
 * - The (non-secret) user profile and the token's `expires_at` live in AsyncStorage so the UI can
 *   render instantly and the app can decide at start-up whether to refresh the token.
 * - Passwords are never stored.
 */
const TOKEN_SERVICE = 'respect.session';
const USER_KEY = 'session.user';
const EXPIRES_KEY = 'session.expiresAt';

let cachedToken: string | null | undefined;

export interface StoredSession {
  user: User;
  /** ISO-8601 expiry of the token. */
  expiresAt: string;
}

export async function getToken(): Promise<string | null> {
  if (cachedToken !== undefined) {
    return cachedToken;
  }
  try {
    const creds = await Keychain.getGenericPassword({ service: TOKEN_SERVICE });
    cachedToken = creds ? creds.password : null;
  } catch {
    cachedToken = null;
  }
  return cachedToken;
}

export async function saveSession(
  user: User,
  token: string,
  expiresAt: string,
): Promise<void> {
  await AsyncStorage.multiSet([
    [USER_KEY, JSON.stringify(user)],
    [EXPIRES_KEY, expiresAt],
  ]);
  cachedToken = token;
  await Keychain.setGenericPassword('token', token, { service: TOKEN_SERVICE });
}

export async function updateStoredUser(user: User): Promise<void> {
  await AsyncStorage.setItem(USER_KEY, JSON.stringify(user));
}

export async function getExpiresAt(): Promise<string | null> {
  return AsyncStorage.getItem(EXPIRES_KEY);
}

export async function loadUser(): Promise<User | null> {
  const raw = await AsyncStorage.getItem(USER_KEY);
  if (!raw) {
    return null;
  }
  try {
    return JSON.parse(raw) as User;
  } catch {
    await AsyncStorage.removeItem(USER_KEY);
    return null;
  }
}

/**
 * The stored profile and token expiry, or null when there is no usable session. A session saved
 * by a pre-v1 app version (no expiry, old profile shape, legacy token) counts as signed out.
 */
export async function loadSession(): Promise<StoredSession | null> {
  const [user, expiresAt] = await Promise.all([loadUser(), getExpiresAt()]);
  if (!user || !expiresAt || typeof user.factoryId !== 'number') {
    return null;
  }
  return { user, expiresAt };
}

export async function clearSession(): Promise<void> {
  cachedToken = null;
  await AsyncStorage.multiRemove([USER_KEY, EXPIRES_KEY]);
  await Keychain.resetGenericPassword({ service: TOKEN_SERVICE });
}
