/** Design tokens. Prefer these over literal colours / sizes in screens. */
export const colors = {
  text: '#000000',
  textMuted: '#555555',
  textSubtle: '#9a9a9a',
  background: '#ffffff',
  surface: '#f5f5f5',
  border: '#eeeeee',
  primary: '#187dff',
  accent: '#6200ee',
  success: '#2e9e44',
  danger: '#d32f2f',
  warning: '#ffc300',
  overlay: 'rgba(0, 0, 0, 0.8)',
  unread: '#187dff',
} as const;

export const spacing = {
  xs: 4,
  sm: 8,
  md: 12,
  lg: 16,
  xl: 24,
} as const;

export const radius = {
  sm: 6,
  md: 10,
  lg: 16,
  pill: 999,
} as const;

export const fontSize = {
  caption: 12,
  small: 14,
  body: 16,
  title: 18,
  heading: 20,
} as const;
