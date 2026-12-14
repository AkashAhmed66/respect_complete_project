import React, { useEffect } from 'react';
import { meApi } from '../api';
import { useAuth } from '../context/AuthContext';
import { openFromPush } from '../navigation/navigationRef';
import {
  onPushTokenRefresh,
  requestPushPermission,
  startPushListeners,
} from './push';
import { subscribePush } from './pushEvents';

/**
 * Owns the app's single Firebase subscription while a user is signed in, and turns
 * "notification opened" events into navigation.
 */
export function PushProvider({ children }: { children: React.ReactNode }) {
  const { status } = useAuth();

  useEffect(() => {
    if (status !== 'signedIn') {
      return undefined;
    }
    requestPushPermission();
    const stopFirebase = startPushListeners();
    const stopTokenRefresh = onPushTokenRefresh(token => {
      // Best effort: the next login registers the token again anyway.
      meApi.updateDeviceToken(token).catch(() => undefined);
    });
    const stopNavigation = subscribePush(event => {
      if (event.reason === 'opened') {
        openFromPush(event.screen, event.item);
      }
    });
    return () => {
      stopFirebase();
      stopTokenRefresh();
      stopNavigation();
    };
  }, [status]);

  return <>{children}</>;
}
