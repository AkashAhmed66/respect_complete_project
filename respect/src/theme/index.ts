/**
 * Design tokens – see docs/DESIGN.md. Screens use these (or the UI kit) and never literal colours / sizes.
 */
export type ColorScheme = 'light' | 'dark';

const lightColors = {
  // Brand: denim blue (primary actions) and thread red (grievances, urgency, "new").
  primary: '#1A5FD0',
  primaryDark: '#144AA6',
  primarySoft: '#E4EDFC',
  accent: '#D32F3C',
  accentSoft: '#FCE8EA',

  // Surfaces
  canvas: '#EAF5F1',
  background: '#FFFFFF',
  surface: '#FFFFFF',
  surfaceSunken: '#F1F6F4',
  border: '#D5E1DD',
  divider: '#E3ECE9',

  // Ink
  text: '#172033',
  textMuted: '#56627A',
  /** Decoration and disabled states only: it does not meet contrast for reading. */
  textSubtle: '#8A94A8',
  onPrimary: '#FFFFFF',
  /** Pure white in both schemes: for text and icons that sit on a saturated fill or a photo. */
  white: '#FFFFFF',

  // Status
  success: '#1E8E5A',
  successSoft: '#E3F5EC',
  warning: '#B26A00',
  warningSoft: '#FFF1D6',
  danger: '#C62828',
  dangerSoft: '#FDE8E8',

  overlay: 'rgba(23, 32, 51, 0.72)',
  unread: '#D32F3C',
};

export type Palette = { [K in keyof typeof lightColors]: string };

/** Night palette: deep green-tinted greys (matching the mint canvas), softened brand colours. */
const darkColors: Palette = {
  primary: '#4A86F0',
  primaryDark: '#1D4690',
  primarySoft: '#1A2A47',
  accent: '#E5575F',
  accentSoft: '#3A1D22',

  canvas: '#0D1412',
  background: '#131C19',
  surface: '#1A2522',
  surfaceSunken: '#141D1B',
  border: '#2E3D39',
  divider: '#243230',

  text: '#E6EDF3',
  textMuted: '#A3B0BC',
  textSubtle: '#6E7C88',
  onPrimary: '#FFFFFF',
  white: '#FFFFFF',

  success: '#3DBE84',
  successSoft: '#14302A',
  warning: '#E0A03A',
  warningSoft: '#352A12',
  danger: '#EF6B6B',
  dangerSoft: '#3A1D1F',

  overlay: 'rgba(0, 0, 0, 0.78)',
  unread: '#E5575F',
};

const lightFeature = {
  notice: '#E0522D',
  tips: '#12904A',
  training: '#1F4FB8',
  grievance: '#D32F3C',
  quiz: '#B86E00',
  survey: '#0B8794',
};

export type FeaturePalette = { [K in keyof typeof lightFeature]: string };

/** Each reads as a fill under white text and as ink on a dark card; only the deep blue needs lifting. */
const darkFeature: FeaturePalette = { ...lightFeature, training: '#3F6FDB' };

const PALETTES: Record<ColorScheme, Palette> = {
  light: lightColors,
  dark: darkColors,
};
const FEATURES: Record<ColorScheme, FeaturePalette> = {
  light: lightFeature,
  dark: darkFeature,
};

let activeScheme: ColorScheme = 'light';

/** The scheme the tokens currently resolve to. The theme provider changes it, then remounts the tree. */
export function getColorScheme(): ColorScheme {
  return activeScheme;
}

export function setActiveColorScheme(scheme: ColorScheme): void {
  activeScheme = scheme;
}

function live<T extends object>(table: Record<ColorScheme, T>): T {
  return new Proxy({} as T, {
    get: (_target, key) =>
      (table[activeScheme] as Record<string | symbol, unknown>)[key],
    ownKeys: () => Reflect.ownKeys(table[activeScheme]),
    getOwnPropertyDescriptor: (_target, key) => ({
      enumerable: true,
      configurable: true,
      value: (table[activeScheme] as Record<string | symbol, unknown>)[key],
    }),
  });
}

/**
 * Colour tokens. Reading one always gives the value for the active scheme, so it is safe at render time.
 * (Module-level constants must not read them; use a function, or `lazyStyles` for style sheets.)
 */
export const colors: Palette = live(PALETTES);

/** One colour per feature: colour + icon + word, so no meaning rests on reading alone. */
export const feature: FeaturePalette = live(FEATURES);

export type FeatureKey = keyof typeof lightFeature;

/**
 * A style sheet that is built on first use for each scheme. Use it instead of `StyleSheet.create` for any
 * sheet that reads `colors` or `feature`: `const styles = lazyStyles(() => StyleSheet.create({ ... }))`.
 */
export function lazyStyles<T extends object>(factory: () => T): T {
  const cache: Partial<Record<ColorScheme, T>> = {};
  const current = (): T => (cache[activeScheme] ??= factory());
  return new Proxy({} as T, {
    get: (_target, key) => (current() as Record<string | symbol, unknown>)[key],
    ownKeys: () => Reflect.ownKeys(current()),
    getOwnPropertyDescriptor: (_target, key) => ({
      enumerable: true,
      configurable: true,
      value: (current() as Record<string | symbol, unknown>)[key],
    }),
  });
}

export const spacing = {
  xs: 4,
  sm: 8,
  md: 12,
  lg: 16,
  xl: 24,
  xxl: 32,
} as const;

export const radius = {
  sm: 8,
  md: 14,
  lg: 16,
  xl: 22,
  pill: 999,
} as const;

export const fontSize = {
  caption: 13,
  small: 14,
  body: 16,
  title: 18,
  heading: 22,
  display: 28,
} as const;

/** Text styles. Prefer `<AppText variant=…>`; these exist for the few places that need a raw style. */
export const typography = {
  display: { fontSize: 28, lineHeight: 34, fontWeight: '700' },
  title: { fontSize: 22, lineHeight: 28, fontWeight: '700' },
  heading: { fontSize: 18, lineHeight: 24, fontWeight: '600' },
  body: { fontSize: 16, lineHeight: 24, fontWeight: '400' },
  bodyStrong: { fontSize: 16, lineHeight: 24, fontWeight: '600' },
  label: { fontSize: 14, lineHeight: 20, fontWeight: '500' },
  caption: { fontSize: 13, lineHeight: 18, fontWeight: '400' },
} as const;

export type TextVariant = keyof typeof typography;

/** Almost flat: structure comes from borders; only floating things lift. */
export const shadow = {
  raised: {
    shadowColor: '#000000',
    shadowOpacity: 0.12,
    shadowRadius: 10,
    shadowOffset: { width: 0, height: 4 },
    elevation: 4,
  },
} as const;

/** Minimum comfortable touch target (dp). */
export const touch = { min: 48, primary: 56 } as const;
