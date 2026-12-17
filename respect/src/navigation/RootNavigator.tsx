import React, { useCallback, useEffect, useState } from 'react';
import { DefaultTheme, NavigationContainer } from '@react-navigation/native';
import { colors } from '../theme';
import { useAuth } from '../context/AuthContext';
import { ScreenLoader } from '../components/ui';
import { getOnboardingSeen, setOnboardingSeen } from '../storage/preferences';
import AuthStack from './AuthStack';
import MainTabs from './MainTabs';
import OnboardingStack from './OnboardingStack';
import { flushPendingPush, navigationRef } from './navigationRef';

/** Screens sit on the canvas colour, so the strip around the floating tab bar shows it too. */
const navTheme = {
  ...DefaultTheme,
  colors: { ...DefaultTheme.colors, background: colors.canvas },
};

/** Signed out → login flow; signed in → the one-time intro, then the main tabs. */
export default function RootNavigator() {
  const { status } = useAuth();
  const [seen, setSeen] = useState<boolean | null>(null);

  useEffect(() => {
    if (status !== 'signedIn' || seen !== null) {
      return;
    }
    let active = true;
    getOnboardingSeen().then(value => {
      if (active) {
        setSeen(value);
      }
    });
    return () => {
      active = false;
    };
  }, [status, seen]);

  const finishOnboarding = useCallback(() => {
    setSeen(true);
    setOnboardingSeen().catch(() => undefined);
  }, []);

  if (status === 'loading' || (status === 'signedIn' && seen === null)) {
    return <ScreenLoader />;
  }

  return (
    <NavigationContainer
      ref={navigationRef}
      theme={navTheme}
      onReady={flushPendingPush}
    >
      {status !== 'signedIn' ? (
        <AuthStack />
      ) : seen ? (
        <MainTabs />
      ) : (
        <OnboardingStack onDone={finishOnboarding} />
      )}
    </NavigationContainer>
  );
}
