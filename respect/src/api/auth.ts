import { Platform } from 'react-native';
import { http } from './client';
import { mapAuthSession } from './mappers';
import { trackRefresh } from './refreshGate';
import type { LoginResponseDto } from './dto';
import type { AuthSession } from '../types/models';

export interface LoginParams {
  /** Email address or phone number; the server tells them apart. */
  identifier: string;
  password: string;
  fcmToken: string | null;
}

/** Refresh must not hold up requests for long, so it has a shorter timeout than the default. */
const REFRESH_TIMEOUT_MS = 8000;

export const devicePlatform = (): 'ios' | 'android' =>
  Platform.OS === 'ios' ? 'ios' : 'android';

export async function login({
  identifier,
  password,
  fcmToken,
}: LoginParams): Promise<AuthSession> {
  const { data } = await http.post<LoginResponseDto>('/auth/login', {
    identifier: identifier.trim(),
    password,
    device: { fcm_token: fcmToken, platform: devicePlatform() },
  });
  return mapAuthSession(data);
}

/** Rotates the token; the old one is revoked. Requests issued meanwhile wait for the result. */
export function refresh(): Promise<AuthSession> {
  return trackRefresh(
    http
      .post<LoginResponseDto>('/auth/refresh', undefined, {
        timeout: REFRESH_TIMEOUT_MS,
      })
      .then(({ data }) => mapAuthSession(data)),
  );
}

/**
 * Revokes the token server-side. Pass the token explicitly when the local session is cleared
 * right after calling this.
 */
export async function logout(token?: string | null): Promise<void> {
  await http.post(
    '/auth/logout',
    undefined,
    token ? { headers: { Authorization: `Bearer ${token}` } } : undefined,
  );
}
