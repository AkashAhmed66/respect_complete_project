import { toApiError } from '../../api';

/** Translation key for a failed sign-in, chosen by the API error `code`. */
export function loginErrorKey(error: unknown): string {
  const { code } = toApiError(error);
  switch (code) {
    case 'invalid_credentials':
      return 'wrongCredentials';
    case 'factory_suspended':
      return 'factorySuspended';
    case 'rate_limited':
      return 'tooManyAttempts';
    case 'network':
      return 'networkError';
    default:
      return 'errorLoading';
  }
}
