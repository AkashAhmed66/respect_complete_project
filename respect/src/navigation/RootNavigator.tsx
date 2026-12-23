import React from 'react';
import {
  DarkTheme,
  DefaultTheme,
  NavigationContainer,
  type InitialState,
  type NavigationState,
} from '@react-navigation/native';
import { colors } from '../theme';
import { useTheme } from '../theme/ThemeProvider';
import { useAuth } from '../context/AuthContext';
import { ScreenLoader } from '../components/ui';
import AuthStack from './AuthStack';
import MainTabs from './MainTabs';
import { flushPendingPush, navigationRef } from './navigationRef';

/**
 * The last navigation state. Switching between light and dark remounts the navigator (so every screen
 * re-reads its colours); starting from this state puts the person back on the screen they were on.
 */
let lastState: NavigationState | undefined;

/** Signed out → login flow; signed in → the main tabs. */
export default function RootNavigator() {
  const { status } = useAuth();
  const { isDark } = useTheme();
  // Screens sit on the canvas colour, so the strip around the floating tab bar shows it too.
  const base = isDark ? DarkTheme : DefaultTheme;
  const navTheme = {
    ...base,
    colors: {
      ...base.colors,
      background: colors.canvas,
      card: colors.surface,
      text: colors.text,
      border: colors.divider,
      primary: colors.primary,
    },
  };

  if (status === 'loading') {
    return <ScreenLoader />;
  }

  return (
    <NavigationContainer
      ref={navigationRef}
      theme={navTheme}
      initialState={lastState as InitialState | undefined}
      onStateChange={state => {
        lastState = state;
      }}
      onReady={flushPendingPush}
    >
      {status !== 'signedIn' ? <AuthStack /> : <MainTabs />}
    </NavigationContainer>
  );
}
