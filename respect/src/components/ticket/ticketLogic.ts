import { pushedItemId, type PushEvent } from '../../services/pushEvents';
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

/**
 * Upload name for a photo that has been re-encoded as JPEG: keeps the picked file's base name but
 * gives it a `.jpg` extension (a `.png`/`.heic` name would not match the JPEG bytes sent).
 */
export function jpegName(name: string | null | undefined): string {
  const base = (name ?? '')
    .replace(/\.[^./\\]*$/, '')
    .replace(/[^A-Za-z0-9._-]+/g, '_')
    .replace(/^[._]+|_+$/g, '');
  return `${base || 'ticket'}.jpg`;
}

/**
 * Has the grievance list caught up with a push? The pushed ticket must be there, and for "closed" it must show as
 * closed (the push can arrive before the API serves the new status).
 */
export function ticketIsUpToDate(
  tickets: { id: number | string; status?: string }[],
  event: PushEvent,
): boolean {
  const id = pushedItemId(event);
  if (id === undefined) {
    return true;
  }
  const ticket = tickets.find(item => String(item.id) === id);
  if (!ticket) {
    return false;
  }
  return event.event === 'closed' ? ticket.status === 'closed' : true;
}
