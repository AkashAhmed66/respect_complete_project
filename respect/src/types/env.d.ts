/**
 * Values from `.env`, inlined at build time by react-native-dotenv (see babel.config.js).
 * Every value may be missing (no .env file, or the line left empty), so they are typed as optional.
 * Read them only through src/config/env.ts.
 */
declare module '@env' {
  export const DEV_API_URL_ANDROID: string | undefined;
  export const DEV_API_URL_IOS: string | undefined;
  export const DEV_API_URL_OVERRIDE: string | undefined;
  export const DEV_IMAGES_URL: string | undefined;
  export const PROD_API_URL: string | undefined;
  export const PROD_IMAGES_URL: string | undefined;
  export const API_TIMEOUT_MS: string | undefined;
}
