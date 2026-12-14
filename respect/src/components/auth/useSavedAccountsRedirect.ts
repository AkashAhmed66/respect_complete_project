import { useEffect, useState } from 'react';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { shouldShowSavedAccounts } from './selectedAccount';
import { getSavedAccounts } from '../../storage/preferences';
import type { AuthStackParamList } from '../../navigation/types';

/** Show the saved-accounts screen first, unless the user chose another account. */
export function useSavedAccountsRedirect(
  navigation: NativeStackNavigationProp<AuthStackParamList>,
): boolean {
  const [checking, setChecking] = useState(shouldShowSavedAccounts());

  useEffect(() => {
    if (!checking) {
      return;
    }
    let active = true;
    getSavedAccounts()
      .then(accounts => {
        if (active && accounts.length > 0) {
          navigation.replace('saveLogin');
        } else if (active) {
          setChecking(false);
        }
      })
      .catch(() => active && setChecking(false));
    return () => {
      active = false;
    };
  }, [checking, navigation]);

  return checking;
}
