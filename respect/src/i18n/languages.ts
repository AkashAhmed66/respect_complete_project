/** Languages the app is translated into. `code` is the ISO 639-1 code. */
export interface Language {
  code: string;
  /** Name in the language itself, shown in the picker. */
  nativeName: string;
  /** Translation key for the language's English name. */
  labelKey: string;
  rtl: boolean;
}

export const LANGUAGES: readonly Language[] = [
  { code: 'en', nativeName: 'English', labelKey: 'english', rtl: false },
  { code: 'bn', nativeName: 'বাংলা', labelKey: 'bangla', rtl: false },
  { code: 'hi', nativeName: 'हिन्दी', labelKey: 'hindi', rtl: false },
  { code: 'ur', nativeName: 'اردو', labelKey: 'urdu', rtl: true },
  { code: 'zh', nativeName: '中文', labelKey: 'chinese', rtl: false },
  { code: 'si', nativeName: 'සිංහල', labelKey: 'sinhala', rtl: false },
  { code: 'vi', nativeName: 'Tiếng Việt', labelKey: 'vietnamese', rtl: false },
  { code: 'km', nativeName: 'ភាសាខ្មែរ', labelKey: 'khmer', rtl: false },
  { code: 'my', nativeName: 'မြန်မာ', labelKey: 'myanmar', rtl: false },
] as const;

export const DEFAULT_LANGUAGE = 'en';

/** Older app versions stored non-standard codes; map them to the ISO ones. */
const LEGACY_CODES: Record<string, string> = {
  cn: 'zh',
  ud: 'ur',
  kr: 'km',
  sl: 'si',
  vm: 'vi',
};

export function normaliseLanguage(code: string | null | undefined): string {
  if (!code) {
    return DEFAULT_LANGUAGE;
  }
  const mapped = LEGACY_CODES[code] ?? code;
  return LANGUAGES.some(language => language.code === mapped)
    ? mapped
    : DEFAULT_LANGUAGE;
}

export function isRtl(code: string): boolean {
  return LANGUAGES.find(language => language.code === code)?.rtl ?? false;
}
