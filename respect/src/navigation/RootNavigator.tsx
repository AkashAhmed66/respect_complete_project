import React from 'react';
import { NavigationContainer } from '@react-navigation/native';
import { useAuth } from '../context/AuthContext';
import { ScreenLoader } from '../components/ui';
import AuthStack from './AuthStack';
import MainTabs from './MainTabs';
import { flushPendingPush, navigationRef } from './navigationRef';

/** Signed out → login flow; signed in → the main tabs. Switching is automatic on sign-in/out. */
export default function RootNavigator() {
  const { status } = useAuth();

  if (status === 'loading') {
    return <ScreenLoader />;
  }

  return (
    <NavigationContainer ref={navigationRef} onReady={flushPendingPush}>
      {status === 'signedIn' ? <MainTabs /> : <AuthStack />}
    </NavigationContainer>
  );
}
