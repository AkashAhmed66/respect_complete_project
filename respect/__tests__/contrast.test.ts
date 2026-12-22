import { contrastRatio, luminance, readableInk } from '../src/utils/contrast';

describe('contrast', () => {
  it('measures black on white as 21', () => {
    expect(contrastRatio('#000000', '#ffffff')).toBeCloseTo(21, 0);
    expect(contrastRatio('#fff', '#000')).toBeCloseTo(21, 0);
  });

  it('ignores things that are not hex colours', () => {
    expect(luminance('red')).toBeNull();
    expect(contrastRatio('red', '#fff')).toBeNull();
  });
});

describe('readableInk', () => {
  const darkSurface = '#1A2522';
  const light = '#E6EDF3';

  it("keeps an author's colour that reads on the card", () => {
    expect(readableInk('#ff0000', undefined, darkSurface, light)).toBe(
      '#ff0000',
    );
  });

  it('replaces black text on a dark card', () => {
    expect(readableInk('#000000', undefined, darkSurface, light)).toBe(light);
  });

  it('replaces white text on a white card', () => {
    expect(readableInk('#ffffff', undefined, '#FFFFFF', '#172033')).toBe(
      '#172033',
    );
  });

  it('uses dark ink on a yellow marker even in dark mode', () => {
    expect(readableInk(undefined, '#ffff00', darkSurface, light)).toBe(
      '#172033',
    );
  });

  it('uses white ink on a dark marker', () => {
    expect(readableInk(undefined, '#222222', darkSurface, light)).toBe(
      '#FFFFFF',
    );
  });

  it('leaves text without author colours alone', () => {
    expect(
      readableInk(undefined, undefined, darkSurface, light),
    ).toBeUndefined();
  });
});
