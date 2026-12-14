import axios from 'axios';
import { API_BASE_URL, REQUEST_TIMEOUT_MS } from '../config/env';
import { getToken } from '../storage/session';
import { emitUnauthorized } from './authEvents';
import { toApiError } from './errors';
import { waitForRefresh } from './refreshGate';

/** The single configured HTTP client used by every API module. */
export const http = axios.create({
  baseURL: API_BASE_URL,
  timeout: REQUEST_TIMEOUT_MS,
  headers: { Accept: 'application/json' },
});

const LOGIN_PATH = '/auth/login';
const REFRESH_PATH = '/auth/refresh';

http.interceptors.request.use(async config => {
  if (config.url !== REFRESH_PATH && config.url !== LOGIN_PATH) {
    await waitForRefresh();
  }
  // An explicit header (e.g. logout, which runs after the session is cleared) wins.
  if (!config.headers.has('Authorization')) {
    const token = await getToken();
    if (token) {
      config.headers.set('Authorization', `Bearer ${token}`);
    }
  }
  return config;
});

http.interceptors.response.use(
  response => response,
  error => {
    const apiError = toApiError(error);
    // Login answers 401 `invalid_credentials` for wrong credentials; the caller handles that.
    const isLogin = error?.config?.url === LOGIN_PATH;
    if (apiError.kind === 'unauthorized' && !isLogin) {
      emitUnauthorized();
    }
    return Promise.reject(apiError);
  },
);
