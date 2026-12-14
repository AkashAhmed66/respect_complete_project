import { mergeMessages } from '../src/components/ticket/useTicketChat';
import type { TicketMessage } from '../src/types/models';

const message = (
  id: number,
  body: string | null = `m${id}`,
): TicketMessage => ({
  id,
  ticketId: 1,
  sender: 'user',
  body,
  isDeleted: body === null,
  editedAt: null,
  replyToId: null,
  createdAt: 'c',
});

describe('mergeMessages', () => {
  it('appends only new messages, oldest first', () => {
    const merged = mergeMessages(
      [message(1), message(2)],
      [message(2), message(3)],
    );
    expect(merged.map(m => m.id)).toEqual([1, 2, 3]);
  });

  it('returns the same list when nothing arrived', () => {
    const current = [message(1)];
    expect(mergeMessages(current, [])).toBe(current);
  });

  it('lets an incoming copy replace an older one with the same id', () => {
    const merged = mergeMessages([message(1, 'old')], [message(1, null)]);
    expect(merged[0].isDeleted).toBe(true);
  });
});
