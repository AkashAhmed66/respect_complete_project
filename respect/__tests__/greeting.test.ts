import {
  firstNameOf,
  greetingKeyForHour,
} from '../src/components/home/greeting';

describe('greetingKeyForHour', () => {
  it.each([
    [0, 'greetingEvening'],
    [4, 'greetingEvening'],
    [5, 'greetingMorning'],
    [11, 'greetingMorning'],
    [12, 'greetingAfternoon'],
    [16, 'greetingAfternoon'],
    [17, 'greetingEvening'],
    [23, 'greetingEvening'],
  ])('hour %i -> %s', (hour, key) => {
    expect(greetingKeyForHour(hour)).toBe(key);
  });
});

describe('firstNameOf', () => {
  it('takes the first word and ignores extra spaces', () => {
    expect(firstNameOf('  Rina  Akter ')).toBe('Rina');
  });
  it('returns an empty string for an empty name', () => {
    expect(firstNameOf('')).toBe('');
  });
});
