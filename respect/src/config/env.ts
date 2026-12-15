import { Platform } from 'react-native';
import {
  API_TIMEOUT_MS,
  DEV_API_URL_ANDROID,
  DEV_API_URL_IOS,
  DEV_API_URL_OVERRIDE,
  DEV_IMAGES_URL,
  PROD_API_URL,
  PROD_IMAGES_URL,
} from '@env';
import { resolveEnv } from './resolveEnv';

/**
 * Environment configuration, from `.env` (template: `.env.example`).
 *
 * - Debug builds call the Laravel API on the developer machine (DEV_API_URL_*): the Android emulator reaches it
 *   at 10.0.2.2, the iOS simulator at localhost, a physical phone through DEV_API_URL_OVERRIDE.
 * - Release builds call the hosted API (PROD_API_URL).
 *
 * This is the only module that reads `@env`.
 */
const env = resolveEnv(
  {
    DEV_API_URL_ANDROID,
    DEV_API_URL_IOS,
    DEV_API_URL_OVERRIDE,
    DEV_IMAGES_URL,
    PROD_API_URL,
    PROD_IMAGES_URL,
    API_TIMEOUT_MS,
  },
  Platform.OS,
  __DEV__,
);

if (__DEV__ && env.problems.length > 0) {
  console.warn(`Check your .env file:\n- ${env.problems.join('\n- ')}`);
}

/** All app traffic goes to the versioned, authenticated API. Image URLs arrive absolute. */
export const API_BASE_URL = env.apiBaseUrl;

/**
 * Only used to resolve the relative image file names inside the dashboard's legacy push payload
 * (see `mapLegacyPushItem`). API v1 responses carry absolute image URLs.
 */
export const LEGACY_IMAGE_BASE_URL = env.imageBaseUrl;

/** Request timeout in milliseconds. */
export const REQUEST_TIMEOUT_MS = env.timeoutMs;
