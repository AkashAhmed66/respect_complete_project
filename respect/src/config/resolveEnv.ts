/**
 * Turns the raw `.env` strings into the app's configuration. Pure (no React Native imports), so it is unit tested.
 * Missing or invalid values fall back to the defaults below, which match `.env.example`.
 */

export interface RawEnv {
  DEV_API_URL_ANDROID?: string;
  DEV_API_URL_IOS?: string;
  DEV_API_URL_OVERRIDE?: string;
  DEV_IMAGES_URL?: string;
  PROD_API_URL?: string;
  PROD_IMAGES_URL?: string;
  API_TIMEOUT_MS?: string;
}

export interface AppEnv {
  /** Root of the site serving the API, e.g. http://10.0.2.2:8000. */
  apiRoot: string;
  /** All app traffic goes to the versioned, authenticated API. */
  apiBaseUrl: string;
  /** Base for relative image names in the dashboard's legacy push payload. */
  imageBaseUrl: string;
  timeoutMs: number;
  /** Settings that were present but unusable; shown as a warning in debug builds. */
  problems: string[];
}

export const DEFAULTS = {
  devApiAndroid: 'http://10.0.2.2:8000',
  devApiIos: 'http://localhost:8000',
  prodApi: 'https://infinitycsr.nbm-intl.com/public',
  timeoutMs: 20000,
} as const;

const API_SUFFIX = '/api/v1';

/**
 * A usable http(s) site root without a trailing slash or `/api/v1`; `undefined` when empty.
 * Invalid values are reported in `problems` and ignored.
 */
export function normaliseUrl(name: string, value: string | undefined, problems: string[]): string | undefined {
  const text = (value ?? '').trim();
  if (text === '') {
    return undefined;
  }
  if (!/^https?:\/\/[^\s/]+/i.test(text)) {
    problems.push(`${name} must start with http:// or https:// (got "${text}")`);
    return undefined;
  }
  let url = text.replace(/\/+$/, '');
  if (url.toLowerCase().endsWith(API_SUFFIX)) {
    url = url.slice(0, -API_SUFFIX.length);
  }
  return url;
}

export function positiveInt(name: string, value: string | undefined, fallback: number, problems: string[]): number {
  const text = (value ?? '').trim();
  if (text === '') {
    return fallback;
  }
  const number = Number(text);
  if (!Number.isInteger(number) || number <= 0) {
    problems.push(`${name} must be a positive whole number of milliseconds (got "${text}")`);
    return fallback;
  }
  return number;
}

export function resolveEnv(raw: RawEnv, platform: string, isDev: boolean): AppEnv {
  const problems: string[] = [];

  const devPlatformApi =
    platform === 'android'
      ? normaliseUrl('DEV_API_URL_ANDROID', raw.DEV_API_URL_ANDROID, problems) ?? DEFAULTS.devApiAndroid
      : normaliseUrl('DEV_API_URL_IOS', raw.DEV_API_URL_IOS, problems) ?? DEFAULTS.devApiIos;
  const devApi = normaliseUrl('DEV_API_URL_OVERRIDE', raw.DEV_API_URL_OVERRIDE, problems) ?? devPlatformApi;
  const prodApi = normaliseUrl('PROD_API_URL', raw.PROD_API_URL, problems) ?? DEFAULTS.prodApi;

  const apiRoot = isDev ? devApi : prodApi;
  const imageBaseUrl =
    (isDev
      ? normaliseUrl('DEV_IMAGES_URL', raw.DEV_IMAGES_URL, problems)
      : normaliseUrl('PROD_IMAGES_URL', raw.PROD_IMAGES_URL, problems)) ?? `${apiRoot}/images`;

  return {
    apiRoot,
    apiBaseUrl: `${apiRoot}${API_SUFFIX}`,
    imageBaseUrl,
    timeoutMs: positiveInt('API_TIMEOUT_MS', raw.API_TIMEOUT_MS, DEFAULTS.timeoutMs, problems),
    problems,
  };
}
