/** WCAG relative luminance of a #rgb or #rrggbb colour, or null when it is not one. */
export function luminance(hex: string): number | null {
  const match = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.exec(hex.trim());
  if (!match) {
    return null;
  }
  const digits =
    match[1].length === 3
      ? match[1]
          .split('')
          .map(c => c + c)
          .join('')
      : match[1];
  const channels = [0, 2, 4].map(i => {
    const value = parseInt(digits.slice(i, i + 2), 16) / 255;
    return value <= 0.03928 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
  });
  return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
}

/** WCAG contrast ratio between two colours (1 to 21); null when either is not a hex colour. */
export function contrastRatio(a: string, b: string): number | null {
  const la = luminance(a);
  const lb = luminance(b);
  if (la === null || lb === null) {
    return null;
  }
  const [hi, lo] = la >= lb ? [la, lb] : [lb, la];
  return (hi + 0.05) / (lo + 0.05);
}

const MIN_READABLE = 3;

/**
 * Text colour for a span of formatted text. Authors pick colours on a white page; on a dark card a black
 * word would vanish, and a highlighted word needs ink that suits its marker. Keeps the author's colour
 * whenever it reads, and otherwise falls back to `fallback` (or black/white on a marker).
 */
export function readableInk(
  color: string | undefined,
  background: string | undefined,
  surface: string,
  fallback: string,
): string | undefined {
  if (background) {
    if (color && (contrastRatio(color, background) ?? 21) >= MIN_READABLE) {
      return color;
    }
    const lum = luminance(background);
    if (lum === null) {
      return color;
    }
    return lum > 0.4 ? '#172033' : '#FFFFFF';
  }
  if (color && (contrastRatio(color, surface) ?? 21) < MIN_READABLE) {
    return fallback;
  }
  return color;
}
