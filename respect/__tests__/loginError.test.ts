import { AxiosError } from 'axios';
import { loginErrorKey } from '../src/components/auth/loginError';
import { submitErrorKey } from '../src/components/survey/submitError';
import { toApiError } from '../src/api/errors';

function failure(status?: number, code?: string): unknown {
  const error = new AxiosError('x');
  if (status !== undefined) {
    error.response = {
      status,
      data: code ? { code } : null,
      statusText: '',
      headers: {},
      config: {} as never,
    };
  }
  return toApiError(error);
}

describe('loginErrorKey', () => {
  it.each([
    [401, 'invalid_credentials', 'wrongCredentials'],
    [403, 'factory_suspended', 'factorySuspended'],
    [429, 'rate_limited', 'tooManyAttempts'],
    [500, 'server_error', 'errorLoading'],
    [422, 'validation_failed', 'errorLoading'],
  ])('maps HTTP %i %s to %s', (status, code, key) => {
    expect(loginErrorKey(failure(status, code))).toBe(key);
  });

  it('maps a missing response to networkError', () => {
    expect(loginErrorKey(failure())).toBe('networkError');
  });

  it('maps anything else to errorLoading', () => {
    expect(loginErrorKey(new Error('boom'))).toBe('errorLoading');
  });
});

describe('submitErrorKey', () => {
  it('distinguishes offline, rate limited and other failures', () => {
    expect(submitErrorKey(failure())).toBe('networkError');
    expect(submitErrorKey(failure(429))).toBe('tooManyAttempts');
    expect(submitErrorKey(failure(422))).toBe('submitFailed');
    expect(submitErrorKey(failure(500))).toBe('submitFailed');
  });
});
