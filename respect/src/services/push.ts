import messaging, {
  type FirebaseMessagingTypes,
} from '@react-native-firebase/messaging';
import { emitPush } from './pushEvents';

/** Ask for notification permission (Android 13+ shows the system prompt). */
export async function requestPushPermission(): Promise<boolean> {
  try {
    const status = await messaging().requestPermission();
    return (
      status === messaging.AuthorizationStatus.AUTHORIZED ||
      status === messaging.AuthorizationStatus.PROVISIONAL
    );
  } catch {
    return false;
  }
}

/**
 * The device FCM token, or null when Firebase is not configured / unavailable.
 * Never throws: push is an enhancement and must not block sign-in.
 */
export async function getPushToken(): Promise<string | null> {
  try {
    await messaging().registerDeviceForRemoteMessages();
    return await messaging().getToken();
  } catch (error) {
    if (__DEV__) {
      console.warn('FCM token unavailable', error);
    }
    return null;
  }
}

/** Called whenever Firebase rotates the device token. Returns the cleanup function. */
export function onPushTokenRefresh(
  listener: (token: string) => void,
): () => void {
  try {
    return messaging().onTokenRefresh(listener);
  } catch {
    return () => undefined;
  }
}

function parseItem(raw: unknown): unknown {
  if (typeof raw !== 'string') {
    return raw;
  }
  try {
    return JSON.parse(raw);
  } catch {
    return undefined;
  }
}

function toEvent(
  message: FirebaseMessagingTypes.RemoteMessage,
  reason: 'foreground' | 'opened',
) {
  const data = message.data ?? {};
  return {
    reason,
    screen: typeof data.screen === 'string' ? data.screen : undefined,
    item: parseItem(data.item),
    event: typeof data.event === 'string' ? data.event : undefined,
  } as const;
}

/**
 * Wire Firebase to the in-app event hub. Call once; returns the cleanup function.
 */
export function startPushListeners(): () => void {
  const offForeground = messaging().onMessage(async message => {
    emitPush(toEvent(message, 'foreground'));
  });
  const offOpened = messaging().onNotificationOpenedApp(message => {
    emitPush(toEvent(message, 'opened'));
  });

  // App launched from a quit state by tapping a notification.
  messaging()
    .getInitialNotification()
    .then(message => {
      if (message) {
        emitPush(toEvent(message, 'opened'));
      }
    })
    .catch(() => undefined);

  return () => {
    offForeground();
    offOpened();
  };
}
