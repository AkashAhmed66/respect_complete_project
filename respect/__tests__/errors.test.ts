import { AxiosError } from 'axios';
import {
  ApiError,
  fieldError,
  hasErrorCode,
  toApiError,
} from '../src/api/errors';

function axiosError(
  status?: number,
  data: unknown = null,
  headers: Record<string, string> = {},
): AxiosError {
  const error = new AxiosError('boom');
  if (status !== undefined) {
    error.response = {
      status,
      data,
      statusText: '',
      headers,
      config: {} as never,
    };
  }
  return error;
}

describe('toApiError', () => {
  it('classifies failures without a response as network errors', () => {
    const error = toApiError(axiosError());
    expect(error.kind).toBe('network');
    expect(error.code).toBe('network');
  });

  it.each([
    [401, 'unauthorized', 'unauthenticated'],
    [403, 'forbidden', 'forbidden'],
    [404, 'notFound', 'not_found'],
    [409, 'conflict', 'conflict'],
    [413, 'validation', 'validation_failed'],
    [422, 'validation', 'validation_failed'],
    [429, 'rateLimited', 'rate_limited'],
    [500, 'server', 'server_error'],
    [503, 'server', 'server_error'],
    [400, 'unknown', 'unknown'],
  ])('maps HTTP %i (no body) to %s / %s', (status, kind, code) => {
    const result = toApiError(axiosError(status));
    expect(result.kind).toBe(kind);
    expect(result.code).toBe(code);
    expect(result.status).toBe(status);
  });

  it('carries the server code, message, field errors and request id', () => {
    const result = toApiError(
      axiosError(422, {
        message: 'Invalid',
        code: 'validation_failed',
        errors: { current_password: ['Wrong.'] },
        request_id: 'req-1',
      }),
    );
    expect(result.message).toBe('Invalid');
    expect(result.errors).toEqual({ current_password: ['Wrong.'] });
    expect(result.requestId).toBe('req-1');
  });

  it('prefers the specific server code over the status default', () => {
    expect(
      toApiError(axiosError(409, { code: 'already_submitted' })).code,
    ).toBe('already_submitted');
    expect(
      toApiError(axiosError(403, { code: 'factory_suspended' })).code,
    ).toBe('factory_suspended');
    expect(
      toApiError(axiosError(401, { code: 'invalid_credentials' })).code,
    ).toBe('invalid_credentials');
  });

  it('falls back to the X-Request-Id header', () => {
    expect(
      toApiError(axiosError(500, null, { 'x-request-id': 'h-1' })).requestId,
    ).toBe('h-1');
  });

  it('keeps an existing ApiError and wraps unknown values', () => {
    const original = new ApiError('server', 'x', 500);
    expect(toApiError(original)).toBe(original);
    expect(toApiError('oops').kind).toBe('unknown');
  });
});

describe('helpers', () => {
  it('hasErrorCode matches the stable code', () => {
    const error = axiosError(409, { code: 'ticket_closed' });
    expect(hasErrorCode(toApiError(error), 'ticket_closed')).toBe(true);
    expect(hasErrorCode(toApiError(error), 'survey_ended')).toBe(false);
    expect(hasErrorCode(new Error('x'), 'ticket_closed')).toBe(false);
  });

  it('fieldError returns the first message for a field', () => {
    const error = axiosError(422, {
      errors: { password: ['Too short.', 'Weak.'] },
    });
    expect(fieldError(error, 'password')).toBe('Too short.');
    expect(fieldError(error, 'title')).toBeUndefined();
  });
});
