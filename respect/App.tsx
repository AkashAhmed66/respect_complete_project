import React, { useEffect, useState } from 'react';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { AuthProvider } from './src/context/AuthContext';
import { NotificationCountsProvider } from './src/context/NotificationCountsContext';
import { PushProvider } from './src/services/PushProvider';
import { initLanguage } from './src/i18n';
import RootNavigator from './src/navigation/RootNavigator';
import { ScreenLoader } from './src/components/ui';

export default function App() {
  const [languageReady, setLanguageReady] = useState(false);

  useEffect(() => {
    // Restore the saved language before the first screen renders (never block on failure).
    initLanguage().finally(() => setLanguageReady(true));
  }, []);

  if (!languageReady) {
    return <ScreenLoader />;
  }

  return (
    <SafeAreaProvider>
      <AuthProvider>
        <NotificationCountsProvider>
          <PushProvider>
            <RootNavigator />
          </PushProvider>
        </NotificationCountsProvider>
      </AuthProvider>
    </SafeAreaProvider>
  );
}
