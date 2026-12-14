import axios from 'axios';
import type { ErrorBodyDto } from './dto';

export type ApiErrorKind =
  | 'network'
  | 'unauthorized'
  | 'forbidden'
  | 'notFound'
  | 'conflict'
  | 'validation'
  | 'rateLimited'
  | 'server'
  | 'unknown';

/** Machine readable codes of the API (`docs/API.md`), plus the client-side `network`/`unknown`. */
export type ApiErrorCode =
  | 'unauthenticated'
  | 'invalid_credentials'
  | 'forbidden'
  | 'factory_suspended'
  | 'not_found'
  | 'conflict'
  | 'already_submitted'
  | 'survey_ended'
  | 'ticket_closed'
  | 'idempotency_in_progress'
  | 'validation_failed'
  | 'rate_limited'
  | 'server_error'
  | 'network'
  | 'unknown'
  | (string & {});

export interface ApiErrorDetails {
  code?: string;
  errors?: Record<string, string[]>;
  requestId?: string;
}

/** A normalised error so screens never have to inspect raw axios errors. */
export class ApiError extends Error {
  readonly kind: ApiErrorKind;
  readonly status?: number;
  /** The server's stable `code` (or a code derived from the HTTP status / `network`). */
  readonly code: ApiErrorCode;
  /** Field errors of a 422 response. */
  readonly errors: Record<string, string[]>;
  readonly requestId?: string;

  constructor(
    kind: ApiErrorKind,
    message: string,
    status?: number,
    details: ApiErrorDetails = {},
  ) {
    super(message);
    this.name = 'ApiError';
    this.kind = kind;
    this.status = status;
    this.code = details.code ?? defaultCode(kind);
    this.errors = details.errors ?? {};
    this.requestId = details.requestId;
  }
}

function defaultCode(kind: ApiErrorKind): ApiErrorCode {
  switch (kind) {
    case 'unauthorized':
      return 'unauthenticated';
    case 'forbidden':
      return 'forbidden';
    case 'notFound':
      return 'not_found';
    case 'conflict':
      return 'conflict';
    case 'validation':
      return 'validation_failed';
    case 'rateLimited':
      return 'rate_limited';
    case 'server':
      return 'server_error';
    case 'network':
      return 'network';
    default:
      return 'unknown';
  }
}

function kindForStatus(status: number): ApiErrorKind {
  if (status === 401) return 'unauthorized';
  if (status === 403) return 'forbidden';
  if (status === 404) return 'notFound';
  if (status === 409) return 'conflict';
  if (status === 413 || status === 422) return 'validation';
  if (status === 429) return 'rateLimited';
  if (status >= 500) return 'server';
  return 'unknown';
}

function readBody(data: unknown): ErrorBodyDto {
  return data !== null && typeof data === 'object'
    ? (data as ErrorBodyDto)
    : {};
}

export function toApiError(error: unknown): ApiError {
  if (error instanceof ApiError) {
    return error;
  }
  if (axios.isAxiosError(error)) {
    if (!error.response) {
      return new ApiError('network', 'Network error');
    }
    const { status, data, headers } = error.response;
    const body = readBody(data);
    const requestId =
      typeof body.request_id === 'string'
        ? body.request_id
        : (headers as Record<string, unknown> | undefined)?.['x-request-id'];
    return new ApiError(
      kindForStatus(status),
      body.message ?? error.message,
      status,
      {
        code: typeof body.code === 'string' ? body.code : undefined,
        errors: body.errors,
        requestId: typeof requestId === 'string' ? requestId : undefined,
      },
    );
  }
  return new ApiError(
    'unknown',
    error instanceof Error ? error.message : 'Unknown error',
  );
}

/** True when `error` is an API error with this stable `code`. */
export function hasErrorCode(error: unknown, code: ApiErrorCode): boolean {
  return toApiError(error).code === code;
}

/** The first server validation message for `field` (422), if any. */
export function fieldError(error: unknown, field: string): string | undefined {
  return toApiError(error).errors[field]?.[0];
}
