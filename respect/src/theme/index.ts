/**
 * Design tokens – see docs/DESIGN.md. Screens use these (or the UI kit) and never literal colours / sizes.
 */
export const colors = {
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

  // Status
  success: '#1E8E5A',
  successSoft: '#E3F5EC',
  warning: '#B26A00',
  warningSoft: '#FFF1D6',
  danger: '#C62828',
  dangerSoft: '#FDE8E8',

  overlay: 'rgba(23, 32, 51, 0.72)',
  unread: '#D32F3C',
} as const;

/** One colour per feature: colour + icon + word, so no meaning rests on reading alone. */
export const feature = {
  notice: '#E0522D',
  tips: '#12904A',
  training: '#1F4FB8',
  grievance: '#D32F3C',
  quiz: '#B86E00',
  survey: '#0B8794',
} as const;

export type FeatureKey = keyof typeof feature;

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
    shadowColor: '#172033',
    shadowOpacity: 0.12,
    shadowRadius: 10,
    shadowOffset: { width: 0, height: 4 },
    elevation: 4,
  },
} as const;

/** Minimum comfortable touch target (dp). */
export const touch = { min: 48, primary: 56 } as const;
