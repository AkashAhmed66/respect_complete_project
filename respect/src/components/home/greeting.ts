export type GreetingKey =
  | 'greetingMorning'
  | 'greetingAfternoon'
  | 'greetingEvening';

/** Which greeting fits the local hour (0-23): morning 05-11, afternoon 12-16, otherwise evening. */
export function greetingKeyForHour(hour: number): GreetingKey {
  if (hour >= 5 && hour < 12) {
    return 'greetingMorning';
  }
  if (hour >= 12 && hour < 17) {
    return 'greetingAfternoon';
  }
  return 'greetingEvening';
}

/** The first word of a full name, for a friendly greeting. */
export function firstNameOf(fullName: string): string {
  return fullName.trim().split(/\s+/)[0] ?? '';
}
