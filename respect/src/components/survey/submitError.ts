import { toApiError } from '../../api';

/** Translation key describing why a submit failed (offline / too many requests / anything else). */
export function submitErrorKey(
  error: unknown,
): 'networkError' | 'tooManyAttempts' | 'submitFailed' {
  const { kind } = toApiError(error);
  if (kind === 'network') {
    return 'networkError';
  }
  return kind === 'rateLimited' ? 'tooManyAttempts' : 'submitFailed';
}
