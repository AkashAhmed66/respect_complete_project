// i18n.js
import i18n from 'i18next';
import { initReactI18next } from 'react-i18next';
import * as Localization from 'react-native-localize';

// Import translations
import en from '../locales/en.json';
import bn from '../locales/bn.json';
import cn from '../locales/Chinese.json';
import hi from '../locales/Hindi.json';
import kr from '../locales/Khmer.json';
import sl from '../locales/Sinhala.json';
import ud from '../locales/Urdu.json';
import vm from '../locales/Veitnamese.json';

// Language detection
const fallback = { languageTag: 'en', isRTL: false };
export const LangResourses = {
      en: { translation: en },
      bn: { translation: bn },
      cn: { translation: cn },
      hi: { translation: hi },
      kr: { translation: kr },
      sl: { translation: sl },
      ud: { translation: ud },
      vm: { translation: vm }   
}
// Configure i18n
i18n
  .use(initReactI18next) // Passes i18n to react-i18next
  .init({
    compatibilityJSON: 'v3',
    fallbackLng: 'en', // Fallback language
    lng: 'en',  // Detects language from device settings
    resources: LangResourses,
    interpolation: {
      escapeValue: false, // React already safe from XSS
    },
  });

export default i18n;
