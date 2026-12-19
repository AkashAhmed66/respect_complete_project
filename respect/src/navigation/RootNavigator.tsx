import React from 'react';
import { DefaultTheme, NavigationContainer } from '@react-navigation/native';
import { colors } from '../theme';
import { useAuth } from '../context/AuthContext';
import { ScreenLoader } from '../components/ui';
import AuthStack from './AuthStack';
import MainTabs from './MainTabs';
import { flushPendingPush, navigationRef } from './navigationRef';

/** Screens sit on the canvas colour, so the strip around the floating tab bar shows it too. */
const navTheme = {
  ...DefaultTheme,
  colors: { ...DefaultTheme.colors, background: colors.canvas },
};

/** Signed out → login flow; signed in → the main tabs. */
export default function RootNavigator() {
  const { status } = useAuth();

  if (status === 'loading') {
    return <ScreenLoader />;
  }

  return (
    <NavigationContainer
      ref={navigationRef}
      theme={navTheme}
      onReady={flushPendingPush}
    >
      {status !== 'signedIn' ? <AuthStack /> : <MainTabs />}
    </NavigationContainer>
  );
}
