import * as authApi from './auth';
import * as meApi from './me';
import * as badgesApi from './badges';
import * as seenApi from './seen';
import * as contentApi from './content';
import * as surveysApi from './surveys';
import * as ticketsApi from './tickets';

export { http } from './client';
export { ApiError, toApiError, hasErrorCode, fieldError } from './errors';
export type { ApiErrorKind, ApiErrorCode } from './errors';
export { onUnauthorized } from './authEvents';
export { createActionKey, newIdempotencyKey } from './idempotency';
export { mapLegacyPushItem } from './mappers';
export type { LocalFile } from './me';
export {
  authApi,
  meApi,
  badgesApi,
  seenApi,
  contentApi,
  surveysApi,
  ticketsApi,
};
