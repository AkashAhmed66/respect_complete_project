import React, { useEffect } from 'react';
import { AppState, type AppStateStatus } from 'react-native';
import { meApi } from '../api';
import { useAuth } from '../context/AuthContext';
import { openFromPush } from '../navigation/navigationRef';
import {
  onPushTokenRefresh,
  requestPushPermission,
  startPushListeners,
} from './push';
import { syncContent } from './contentSync';
import { emitPush, subscribePush } from './pushEvents';

/**
 * Owns the app's single Firebase subscription while a user is signed in, turns "notification opened" events
 * into navigation, and announces when the app returns to the foreground.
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
      // Keep the saved copies of the lists current, whether or not the list is open.
      syncContent(event).catch(() => undefined);
      if (event.reason === 'opened') {
        openFromPush(event.screen, event.item);
      }
    });
    // A notification that arrived while the app was in the background never reaches `onMessage`, so whatever
    // is on screen would stay stale: coming back to the foreground refreshes it like a push would.
    let previous: AppStateStatus = AppState.currentState;
    const appState = AppState.addEventListener('change', next => {
      if (next === 'active' && previous !== 'active') {
        emitPush({ reason: 'resume' });
      }
      previous = next;
    });
    return () => {
      stopFirebase();
      stopTokenRefresh();
      stopNavigation();
      appState.remove();
    };
  }, [status]);

  return <>{children}</>;
}
