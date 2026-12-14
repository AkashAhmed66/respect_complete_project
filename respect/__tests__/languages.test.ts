import {
  DEFAULT_LANGUAGE,
  LANGUAGES,
  isRtl,
  normaliseLanguage,
} from '../src/i18n/languages';
import en from '../src/i18n/locales/en.json';

describe('normaliseLanguage', () => {
  it('maps legacy non-ISO codes to ISO codes', () => {
    expect(normaliseLanguage('cn')).toBe('zh');
    expect(normaliseLanguage('ud')).toBe('ur');
    expect(normaliseLanguage('kr')).toBe('km');
    expect(normaliseLanguage('sl')).toBe('si');
    expect(normaliseLanguage('vm')).toBe('vi');
  });

  it('keeps supported codes and falls back to the default', () => {
    expect(normaliseLanguage('bn')).toBe('bn');
    expect(normaliseLanguage('xx')).toBe(DEFAULT_LANGUAGE);
    expect(normaliseLanguage(null)).toBe(DEFAULT_LANGUAGE);
  });
});

describe('isRtl', () => {
  it('only Urdu is right-to-left', () => {
    expect(LANGUAGES.filter(l => isRtl(l.code)).map(l => l.code)).toEqual([
      'ur',
    ]);
  });
});

describe('locale files', () => {
  it.each(LANGUAGES.map(l => l.code))('%s has every English key', code => {
    const locale = require(`../src/i18n/locales/${code}.json`);
    const missing = Object.keys(en).filter(key => !(key in locale));
    expect(missing).toEqual([]);
  });
});
