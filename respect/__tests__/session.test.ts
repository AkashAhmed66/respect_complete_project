import AsyncStorage from '@react-native-async-storage/async-storage';
import * as Keychain from 'react-native-keychain';
import {
  clearSession,
  getExpiresAt,
  getToken,
  loadSession,
  loadUser,
  saveSession,
} from '../src/storage/session';
import {
  getSavedAccounts,
  removeSavedAccount,
  saveAccount,
} from '../src/storage/preferences';
import type { User } from '../src/types/models';

const user: User = {
  id: 1,
  name: 'Worker',
  email: 'w@example.com',
  phone: '017',
  countryCode: null,
  imageUrl: null,
  roleId: 3,
  factoryId: 33,
  factoryName: 'F',
  department: 'Production',
  section: null,
  companyId: null,
  designation: null,
  gender: null,
};

const EXPIRES = '2027-02-12T10:00:00+00:00';

beforeEach(async () => {
  await AsyncStorage.clear();
  await clearSession();
});

describe('session storage', () => {
  it('stores the token in the keystore, never in AsyncStorage', async () => {
    await saveSession(user, 'secret-token', EXPIRES);

    expect(await getToken()).toBe('secret-token');
    expect(Keychain.setGenericPassword).toHaveBeenCalledWith(
      'token',
      'secret-token',
      expect.anything(),
    );
    const keys = await AsyncStorage.getAllKeys();
    const values = await AsyncStorage.multiGet(keys);
    expect(JSON.stringify(values)).not.toContain('secret-token');
  });

  it('round-trips the user profile and clears everything on sign-out', async () => {
    await saveSession(user, 'secret-token', EXPIRES);
    expect(await loadUser()).toEqual(user);

    await clearSession();
    expect(await loadUser()).toBeNull();
    expect(await getToken()).toBeNull();
  });

  it('restores the profile together with the token expiry', async () => {
    await saveSession(user, 'secret-token', EXPIRES);
    expect(await loadSession()).toEqual({ user, expiresAt: EXPIRES });
    expect(await getExpiresAt()).toBe(EXPIRES);
  });

  it('treats a pre-v1 session (no expiry / old profile shape) as signed out', async () => {
    await AsyncStorage.setItem(
      'session.user',
      JSON.stringify({ id: 1, factory_id: 33 }),
    );
    expect(await loadSession()).toBeNull();
    await AsyncStorage.setItem('session.expiresAt', EXPIRES);
    expect(await loadSession()).toBeNull();
  });

  it('replaces the stored token and expiry on refresh', async () => {
    await saveSession(user, 'old', EXPIRES);
    await saveSession(user, 'new', '2027-05-01T00:00:00+00:00');
    expect(await getToken()).toBe('new');
    expect(await getExpiresAt()).toBe('2027-05-01T00:00:00+00:00');
  });

  it('recovers from a corrupted stored profile', async () => {
    await AsyncStorage.setItem('session.user', '{not json');
    expect(await loadUser()).toBeNull();
  });
});

describe('saved accounts', () => {
  it('never persists a password and de-duplicates by id', async () => {
    await saveAccount({
      id: 1,
      identifier: 'a@x.com',
      name: 'A',
      imageUrl: null,
    });
    await saveAccount({ id: 2, identifier: '017', name: 'B', imageUrl: null });
    await saveAccount({
      id: 1,
      identifier: 'a@x.com',
      name: 'A2',
      imageUrl: null,
    });

    const accounts = await getSavedAccounts();
    expect(accounts.map(a => a.id)).toEqual([1, 2]);
    expect(accounts[0].name).toBe('A2');
    expect(JSON.stringify(accounts)).not.toMatch(/password/i);

    await removeSavedAccount(1);
    expect((await getSavedAccounts()).map(a => a.id)).toEqual([2]);
  });
});

describe('saved accounts from older versions', () => {
  it('drops relative image names that cannot be loaded any more', async () => {
    await AsyncStorage.setItem(
      'prefs.savedAccounts',
      JSON.stringify([
        { id: 1, identifier: 'a', name: 'A', imageUrl: 'old.jpg' },
        { id: 2, identifier: 'b', name: 'B', imageUrl: 'https://cdn/x.jpg' },
      ]),
    );
    const accounts = await getSavedAccounts();
    expect(accounts[0].imageUrl).toBeNull();
    expect(accounts[1].imageUrl).toBe('https://cdn/x.jpg');
  });
});
