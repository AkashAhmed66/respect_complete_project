import i18n from 'i18next';
import { initReactI18next } from 'react-i18next';
import { I18nManager } from 'react-native';
import RNRestart from 'react-native-restart';
import { getLanguage, setLanguage } from '../storage/preferences';
import { DEFAULT_LANGUAGE, isRtl, normaliseLanguage } from './languages';
import en from './locales/en.json';
import bn from './locales/bn.json';
import hi from './locales/hi.json';
import ur from './locales/ur.json';
import zh from './locales/zh.json';
import si from './locales/si.json';
import vi from './locales/vi.json';
import km from './locales/km.json';
import my from './locales/my.json';

i18n.use(initReactI18next).init({
  fallbackLng: DEFAULT_LANGUAGE,
  lng: DEFAULT_LANGUAGE,
  resources: {
    en: { translation: en },
    bn: { translation: bn },
    hi: { translation: hi },
    ur: { translation: ur },
    zh: { translation: zh },
    si: { translation: si },
    vi: { translation: vi },
    km: { translation: km },
    my: { translation: my },
  },
  // React already escapes output.
  interpolation: { escapeValue: false },
  returnNull: false,
});

/** Restore the saved language at start-up (migrating legacy codes). */
export async function initLanguage(): Promise<void> {
  const stored = await getLanguage();
  const code = normaliseLanguage(stored);
  if (stored !== code) {
    await setLanguage(code);
  }
  await i18n.changeLanguage(code);
  // RTL needs a layout flip that only takes effect after a restart; do it once on first mismatch.
  if (I18nManager.isRTL !== isRtl(code)) {
    I18nManager.allowRTL(isRtl(code));
    I18nManager.forceRTL(isRtl(code));
    RNRestart.restart();
  }
}

/** Switch language, persist it, and restart if the text direction changes. */
export async function changeLanguage(rawCode: string): Promise<void> {
  const code = normaliseLanguage(rawCode);
  await setLanguage(code);
  await i18n.changeLanguage(code);
  if (I18nManager.isRTL !== isRtl(code)) {
    I18nManager.allowRTL(isRtl(code));
    I18nManager.forceRTL(isRtl(code));
    RNRestart.restart();
  }
}

export default i18n;
