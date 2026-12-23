import { StyleSheet } from 'react-native';
import {
  colors,
  feature,
  getColorScheme,
  lazyStyles,
  setActiveColorScheme,
} from '../src/theme';
import { contrastRatio } from '../src/utils/contrast';

afterEach(() => setActiveColorScheme('light'));

describe('colour tokens', () => {
  it('follow the active scheme', () => {
    setActiveColorScheme('light');
    const light = colors.canvas;
    setActiveColorScheme('dark');
    expect(getColorScheme()).toBe('dark');
    expect(colors.canvas).not.toBe(light);
  });

  it('give both schemes the same set of keys', () => {
    setActiveColorScheme('light');
    const lightKeys = Object.keys(colors).sort();
    const lightFeature = Object.keys(feature).sort();
    setActiveColorScheme('dark');
    expect(Object.keys(colors).sort()).toEqual(lightKeys);
    expect(Object.keys(feature).sort()).toEqual(lightFeature);
  });

  it('keeps body text readable on every surface in both schemes', () => {
    for (const scheme of ['light', 'dark'] as const) {
      setActiveColorScheme(scheme);
      for (const surface of [
        colors.canvas,
        colors.surface,
        colors.surfaceSunken,
      ]) {
        expect(contrastRatio(colors.text, surface)).toBeGreaterThanOrEqual(7);
        expect(contrastRatio(colors.textMuted, surface)).toBeGreaterThanOrEqual(
          4.5,
        );
      }
    }
  });

  it('keeps white text readable on every feature colour in both schemes', () => {
    for (const scheme of ['light', 'dark'] as const) {
      setActiveColorScheme(scheme);
      for (const value of Object.values(feature)) {
        expect(contrastRatio('#FFFFFF', value)).toBeGreaterThanOrEqual(3.5);
      }
    }
  });
});

describe('lazyStyles', () => {
  it('rebuilds the sheet for the active scheme', () => {
    const styles = lazyStyles(() =>
      StyleSheet.create({ box: { backgroundColor: colors.surface } }),
    );
    setActiveColorScheme('light');
    const light = StyleSheet.flatten(styles.box).backgroundColor;
    setActiveColorScheme('dark');
    const dark = StyleSheet.flatten(styles.box).backgroundColor;
    expect(dark).not.toBe(light);
    setActiveColorScheme('light');
    expect(StyleSheet.flatten(styles.box).backgroundColor).toBe(light);
  });
});
