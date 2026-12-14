import {
  canLeaveStep,
  groupMessagesByDay,
  validateDetails,
} from '../src/components/ticket/ticketLogic';
import type { TicketMessage } from '../src/types/models';

const message = (id: number, createdAt: string): TicketMessage => ({
  id,
  ticketId: 1,
  sender: 'user',
  body: `m${id}`,
  isDeleted: false,
  editedAt: null,
  replyToId: null,
  createdAt,
});

describe('groupMessagesByDay', () => {
  it('puts one separator before each new day', () => {
    const items = groupMessagesByDay([
      message(1, '2026-12-12 08:00:00'),
      message(2, '2026-12-12 09:30:00'),
      message(3, '2026-12-13 10:00:00'),
    ]);
    expect(items.map(i => i.type)).toEqual([
      'separator',
      'message',
      'message',
      'separator',
      'message',
    ]);
  });

  it('returns nothing for an empty chat and skips unreadable dates', () => {
    expect(groupMessagesByDay([])).toEqual([]);
    expect(groupMessagesByDay([message(1, 'nope')]).map(i => i.type)).toEqual([
      'message',
    ]);
  });
});

describe('wizard step validation', () => {
  it('requires a title and details', () => {
    expect(validateDetails('  ', '')).toEqual({
      title: 'required',
      details: 'required',
    });
    expect(validateDetails('Late pay', 'Not paid')).toEqual({});
  });

  it('lets step 1 pass with a category and step 2 with valid details', () => {
    expect(canLeaveStep(1, '', '', '')).toBe(false);
    expect(canLeaveStep(1, 'Food', '', '')).toBe(true);
    expect(canLeaveStep(2, 'Food', 'a', '')).toBe(false);
    expect(canLeaveStep(2, 'Food', 'a', 'b')).toBe(true);
  });
});
