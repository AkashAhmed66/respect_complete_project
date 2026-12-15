import { DEFAULTS, resolveEnv } from '../src/config/resolveEnv';

describe('resolveEnv', () => {
  it('falls back to the built-in defaults when nothing is set', () => {
    const android = resolveEnv({}, 'android', true);
    expect(android.apiBaseUrl).toBe(`${DEFAULTS.devApiAndroid}/api/v1`);
    expect(android.imageBaseUrl).toBe(`${DEFAULTS.devApiAndroid}/images`);
    expect(android.timeoutMs).toBe(20000);
    expect(android.problems).toEqual([]);

    expect(resolveEnv({}, 'ios', true).apiBaseUrl).toBe('http://localhost:8000/api/v1');
    expect(resolveEnv({}, 'android', false).apiBaseUrl).toBe(`${DEFAULTS.prodApi}/api/v1`);
  });

  it('treats empty and blank values as not set', () => {
    const env = resolveEnv(
      { DEV_API_URL_OVERRIDE: '', DEV_API_URL_ANDROID: '   ', API_TIMEOUT_MS: '' },
      'android',
      true,
    );
    expect(env.apiRoot).toBe(DEFAULTS.devApiAndroid);
    expect(env.timeoutMs).toBe(DEFAULTS.timeoutMs);
    expect(env.problems).toEqual([]);
  });

  it('picks the platform address in debug builds and the production address in release builds', () => {
    const raw = {
      DEV_API_URL_ANDROID: 'http://10.0.2.2:9000',
      DEV_API_URL_IOS: 'http://127.0.0.1:9000',
      PROD_API_URL: 'https://api.example.com',
    };
    expect(resolveEnv(raw, 'android', true).apiRoot).toBe('http://10.0.2.2:9000');
    expect(resolveEnv(raw, 'ios', true).apiRoot).toBe('http://127.0.0.1:9000');
    expect(resolveEnv(raw, 'ios', false).apiRoot).toBe('https://api.example.com');
  });

  it('lets the override win over both platform addresses, in debug builds only', () => {
    const raw = { DEV_API_URL_ANDROID: 'http://10.0.2.2:8000', DEV_API_URL_OVERRIDE: 'http://192.168.1.20:8000' };
    expect(resolveEnv(raw, 'android', true).apiRoot).toBe('http://192.168.1.20:8000');
    expect(resolveEnv(raw, 'ios', true).apiRoot).toBe('http://192.168.1.20:8000');
    expect(resolveEnv(raw, 'android', false).apiRoot).toBe(DEFAULTS.prodApi);
  });

  it('accepts addresses written with a trailing slash or with /api/v1', () => {
    expect(resolveEnv({ PROD_API_URL: ' https://api.example.com/app/ ' }, 'android', false).apiBaseUrl).toBe(
      'https://api.example.com/app/api/v1',
    );
    expect(resolveEnv({ PROD_API_URL: 'https://api.example.com/API/V1/' }, 'android', false).apiBaseUrl).toBe(
      'https://api.example.com/api/v1',
    );
  });

  it('uses the image address for the current build type', () => {
    const raw = {
      DEV_IMAGES_URL: 'http://10.0.2.2:8001/images/',
      PROD_API_URL: 'https://api.example.com',
      PROD_IMAGES_URL: 'https://cdn.example.com/images',
    };
    expect(resolveEnv(raw, 'android', true).imageBaseUrl).toBe('http://10.0.2.2:8001/images');
    expect(resolveEnv(raw, 'android', false).imageBaseUrl).toBe('https://cdn.example.com/images');
    expect(resolveEnv({ PROD_API_URL: 'https://api.example.com' }, 'android', false).imageBaseUrl).toBe(
      'https://api.example.com/images',
    );
  });

  it('reports unusable values and falls back instead of breaking every request', () => {
    const env = resolveEnv(
      { DEV_API_URL_ANDROID: '10.0.2.2:8000', API_TIMEOUT_MS: '20s' },
      'android',
      true,
    );
    expect(env.apiRoot).toBe(DEFAULTS.devApiAndroid);
    expect(env.timeoutMs).toBe(DEFAULTS.timeoutMs);
    expect(env.problems).toHaveLength(2);
    expect(env.problems[0]).toContain('DEV_API_URL_ANDROID');
    expect(env.problems[1]).toContain('API_TIMEOUT_MS');

    expect(resolveEnv({ API_TIMEOUT_MS: '0' }, 'ios', true).problems).toHaveLength(1);
    expect(resolveEnv({ API_TIMEOUT_MS: '-5' }, 'ios', true).timeoutMs).toBe(DEFAULTS.timeoutMs);
    expect(resolveEnv({ API_TIMEOUT_MS: '45000' }, 'ios', true).timeoutMs).toBe(45000);
  });
});
