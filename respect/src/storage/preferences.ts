import AsyncStorage from '@react-native-async-storage/async-storage';

const LANGUAGE_KEY = 'prefs.language';
const SAVED_ACCOUNTS_KEY = 'prefs.savedAccounts';

export async function getLanguage(): Promise<string | null> {
  return AsyncStorage.getItem(LANGUAGE_KEY);
}

export async function setLanguage(code: string): Promise<void> {
  await AsyncStorage.setItem(LANGUAGE_KEY, code);
}

/**
 * A remembered login identifier for the "saved accounts" screen.
 * Only non-secret display data is kept: the user still types the password.
 */
export interface SavedAccount {
  id: number;
  /** The email or phone the user signs in with. */
  identifier: string;
  name: string;
  imageUrl: string | null;
}

export async function getSavedAccounts(): Promise<SavedAccount[]> {
  const raw = await AsyncStorage.getItem(SAVED_ACCOUNTS_KEY);
  if (!raw) {
    return [];
  }
  try {
    const parsed = JSON.parse(raw);
    if (!Array.isArray(parsed)) {
      return [];
    }
    // Accounts saved by pre-v1 versions hold relative image names; only absolute URLs are usable.
    return (parsed as SavedAccount[]).map(account => ({
      ...account,
      imageUrl:
        account.imageUrl && /^https?:\/\//i.test(account.imageUrl)
          ? account.imageUrl
          : null,
    }));
  } catch {
    return [];
  }
}

export async function saveAccount(account: SavedAccount): Promise<void> {
  const existing = await getSavedAccounts();
  const next = [account, ...existing.filter(a => a.id !== account.id)];
  await AsyncStorage.setItem(SAVED_ACCOUNTS_KEY, JSON.stringify(next));
}

export async function removeSavedAccount(id: number): Promise<void> {
  const existing = await getSavedAccounts();
  await AsyncStorage.setItem(
    SAVED_ACCOUNTS_KEY,
    JSON.stringify(existing.filter(a => a.id !== id)),
  );
}

const ONBOARDING_SEEN_KEY = 'prefs.onboardingSeen';

/** Whether this device has already shown the first-run intro (kept across sign-out/sign-in). */
export async function getOnboardingSeen(): Promise<boolean> {
  return (await AsyncStorage.getItem(ONBOARDING_SEEN_KEY)) === '1';
}

export async function setOnboardingSeen(): Promise<void> {
  await AsyncStorage.setItem(ONBOARDING_SEEN_KEY, '1');
}
