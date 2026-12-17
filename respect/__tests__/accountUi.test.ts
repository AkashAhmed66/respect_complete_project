import {
  MIN_PASSWORD_LENGTH,
  passwordProblem,
} from '../src/components/profile/passwordRules';
import { profileSubtitle } from '../src/components/profile/profileInfo';

describe('passwordProblem', () => {
  it('flags the first empty field', () => {
    expect(passwordProblem('', '', '')).toEqual({
      field: 'old',
      key: 'fillAllFields',
    });
    expect(passwordProblem('old', '', '')?.field).toBe('new');
  });

  it('rejects a short or unchanged new password', () => {
    const short = 'x'.repeat(MIN_PASSWORD_LENGTH - 1);
    expect(passwordProblem('old', short, short)?.key).toBe('passwordTooShort');
    expect(passwordProblem('samepass1', 'samepass1', 'samepass1')?.key).toBe(
      'newPasswordSameAsOld',
    );
  });

  it('rejects a mismatched confirmation on the confirm field', () => {
    expect(passwordProblem('oldpass12', 'newpass12', 'newpass13')).toEqual({
      field: 'confirm',
      key: 'passwordsDoNotMatch',
    });
  });

  it('accepts a valid change', () => {
    expect(passwordProblem('oldpass12', 'newpass12', 'newpass12')).toBeNull();
  });
});

describe('profileSubtitle', () => {
  it('joins factory and department, skipping blanks', () => {
    expect(profileSubtitle({ factoryName: 'Acme', department: 'Sewing' })).toBe(
      'Acme · Sewing',
    );
    expect(profileSubtitle({ factoryName: 'Acme', department: ' ' })).toBe(
      'Acme',
    );
    expect(profileSubtitle({ factoryName: null, department: null })).toBe('');
  });
});
