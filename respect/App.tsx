import React, { useEffect, useState } from 'react';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { AuthProvider } from './src/context/AuthContext';
import { NotificationCountsProvider } from './src/context/NotificationCountsContext';
import { PushProvider } from './src/services/PushProvider';
import { initLanguage } from './src/i18n';
import {
  ThemeProvider,
  ThemeRemount,
  loadTheme,
} from './src/theme/ThemeProvider';
import type { ThemePreference } from './src/storage/preferences';
import RootNavigator from './src/navigation/RootNavigator';
import { ScreenLoader } from './src/components/ui';

export default function App() {
  const [languageReady, setLanguageReady] = useState(false);
  const [themePreference, setThemePreference] =
    useState<ThemePreference>('system');

  useEffect(() => {
    // Restore the saved language before the first screen renders (never block on failure).
    // Restore the saved colour scheme too, so the first screen is already in the right one.
    Promise.all([
      initLanguage().catch(() => {}),
      loadTheme().then(setThemePreference),
    ]).finally(() => setLanguageReady(true));
  }, []);

  if (!languageReady) {
    return <ScreenLoader />;
  }

  return (
    <SafeAreaProvider>
      <ThemeProvider initial={themePreference}>
        <AuthProvider>
          <NotificationCountsProvider>
            <PushProvider>
              <ThemeRemount>
                <RootNavigator />
              </ThemeRemount>
            </PushProvider>
          </NotificationCountsProvider>
        </AuthProvider>
      </ThemeProvider>
    </SafeAreaProvider>
  );
}
