import type { TicketMessage } from '../../types/models';
import { parseTimestamp } from './formatDate';

export type ChatItem =
  | { type: 'separator'; key: string; date: string }
  | { type: 'message'; key: string; message: TicketMessage };

const dayKey = (date: Date) =>
  `${date.getFullYear()}-${date.getMonth() + 1}-${date.getDate()}`;

/** Messages (oldest first) with a date separator before the first message of each calendar day. */
export function groupMessagesByDay(messages: TicketMessage[]): ChatItem[] {
  const items: ChatItem[] = [];
  let lastDay: string | null = null;
  messages.forEach(message => {
    const date = parseTimestamp(message.createdAt);
    const day = date ? dayKey(date) : null;
    if (day !== null && day !== lastDay) {
      items.push({
        type: 'separator',
        key: `day-${day}`,
        date: message.createdAt,
      });
      lastDay = day;
    }
    items.push({ type: 'message', key: `m-${message.id}`, message });
  });
  return items;
}

export const TITLE_MAX = 200;
export const DETAILS_MAX = 4000;

export type DetailsErrors = { title?: 'required'; details?: 'required' };

/** Step 2 rules: a title and details are required (whitespace does not count). */
export function validateDetails(title: string, details: string): DetailsErrors {
  const errors: DetailsErrors = {};
  if (!title.trim()) {
    errors.title = 'required';
  }
  if (!details.trim()) {
    errors.details = 'required';
  }
  return errors;
}

/** Step 1 needs a category; step 2 needs valid details. */
export function canLeaveStep(
  step: 1 | 2,
  topic: string,
  title: string,
  details: string,
): boolean {
  return step === 1
    ? topic !== ''
    : topic !== '' && Object.keys(validateDetails(title, details)).length === 0;
}
