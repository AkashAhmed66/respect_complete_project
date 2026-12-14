import { Platform } from 'react-native';

/**
 * Environment configuration.
 *
 * - Development: the Laravel API runs on the developer machine
 *   (`php artisan serve --host=0.0.0.0 --port=8000`). The Android emulator reaches the host
 *   machine at 10.0.2.2, the iOS simulator at localhost.
 * - Production: the hosted API.
 */
const DEV_HOST = Platform.select({
  android: 'http://10.0.2.2:8000',
  default: 'http://localhost:8000',
});

const PROD_API_ROOT = 'https://infinitycsr.nbm-intl.com/public';

const ROOT = __DEV__ ? DEV_HOST : PROD_API_ROOT;

/** All app traffic goes to the versioned, authenticated API. Image URLs arrive absolute. */
export const API_BASE_URL = `${ROOT}/api/v1`;

/**
 * Only used to resolve the relative image file names inside the dashboard's legacy push payload
 * (see `mapLegacyPushItem`). API v1 responses carry absolute image URLs.
 */
export const LEGACY_IMAGE_BASE_URL = `${ROOT}/images`;

/** Request timeout in milliseconds. */
export const REQUEST_TIMEOUT_MS = 20000;
