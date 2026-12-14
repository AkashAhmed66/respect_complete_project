import { http } from './client';
import { mapUser, unwrapResource } from './mappers';
import type { UserDto } from './dto';
import type { User } from '../types/models';

export interface LocalFile {
  uri: string;
  name: string;
  type: string;
}

export async function fetchMe(): Promise<User> {
  const { data } = await http.get<UserDto | { data: UserDto }>('/me');
  return mapUser(unwrapResource(data));
}

export interface ChangePasswordParams {
  currentPassword: string;
  password: string;
  passwordConfirmation: string;
}

/**
 * Throws an `ApiError`; a `validation` error with `errors.current_password` means the old password
 * was wrong, `errors.password` a weak new one.
 */
export async function changePassword(
  params: ChangePasswordParams,
): Promise<void> {
  await http.put('/me/password', {
    current_password: params.currentPassword,
    password: params.password,
    password_confirmation: params.passwordConfirmation,
  });
}

export async function changeProfilePicture(image: LocalFile): Promise<User> {
  const form = new FormData();
  form.append('image', image as unknown as Blob);
  const { data } = await http.post<UserDto | { data: UserDto }>(
    '/me/photo',
    form,
    {
      headers: { 'Content-Type': 'multipart/form-data' },
    },
  );
  return mapUser(unwrapResource(data));
}

/** Register a refreshed FCM token (`null` clears it). */
export async function updateDeviceToken(
  fcmToken: string | null,
): Promise<void> {
  await http.put('/me/device', { fcm_token: fcmToken });
}
