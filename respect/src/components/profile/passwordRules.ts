/** The API rejects shorter passwords. */
export const MIN_PASSWORD_LENGTH = 8;

export type PasswordField = 'old' | 'new' | 'confirm';

export interface PasswordProblem {
  field: PasswordField;
  /** Translation key; interpolate `{ count: MIN_PASSWORD_LENGTH }`. */
  key: string;
}

/** The first problem with the three password inputs, shown under the field it belongs to. */
export function passwordProblem(
  oldPass: string,
  newPass: string,
  confirm: string,
): PasswordProblem | null {
  if (!oldPass) {
    return { field: 'old', key: 'fillAllFields' };
  }
  if (!newPass) {
    return { field: 'new', key: 'fillAllFields' };
  }
  if (newPass.length < MIN_PASSWORD_LENGTH) {
    return { field: 'new', key: 'passwordTooShort' };
  }
  if (newPass === oldPass) {
    return { field: 'new', key: 'newPasswordSameAsOld' };
  }
  if (!confirm) {
    return { field: 'confirm', key: 'fillAllFields' };
  }
  if (newPass !== confirm) {
    return { field: 'confirm', key: 'passwordsDoNotMatch' };
  }
  return null;
}
