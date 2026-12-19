import React from 'react';
import ReactTestRenderer, { act } from 'react-test-renderer';
import {
  messageFingerprint,
  useTicketChat,
} from '../src/components/ticket/useTicketChat';
import { ticketsApi } from '../src/api';
import type { Ticket, TicketMessage } from '../src/types/models';

jest.mock('../src/api', () => {
  const actual = jest.requireActual('../src/api');
  return {
    ...actual,
    ticketsApi: {
      fetchMessages: jest.fn(),
      fetchTicket: jest.fn(),
      sendMessage: jest.fn(),
    },
  };
});

const api = ticketsApi as unknown as {
  fetchMessages: jest.Mock;
  fetchTicket: jest.Mock;
};

const message = (
  id: number,
  body: string | null = `m${id}`,
  editedAt: string | null = null,
): TicketMessage => ({
  id,
  ticketId: 5,
  sender: 'admin',
  body,
  isDeleted: body === null,
  editedAt,
  replyToId: null,
  createdAt: 'c',
});

const ticket = (status: 'open' | 'closed' = 'open') =>
  ({ id: 5, status } as unknown as Ticket);

type Chat = ReturnType<typeof useTicketChat>;

async function renderChat() {
  let latest!: Chat;
  function Probe() {
    latest = useTicketChat(ticket());
    return null;
  }
  await act(async () => {
    ReactTestRenderer.create(<Probe />);
  });
  return () => latest;
}

const push = (
  get: () => Chat,
  event: Parameters<Chat['syncFromPush']>[0],
  ms = 20000,
) =>
  act(async () => {
    get().syncFromPush(event);
    await jest.advanceTimersByTimeAsync(ms);
  });

describe('messageFingerprint', () => {
  it('changes when a message is edited or deleted, not when nothing changed', () => {
    const base = [message(1), message(2)];
    expect(messageFingerprint(base)).toBe(
      messageFingerprint([message(1), message(2)]),
    );
    expect(messageFingerprint(base)).not.toBe(
      messageFingerprint([message(1), message(2, 'new text', 'now')]),
    );
    expect(messageFingerprint(base)).not.toBe(
      messageFingerprint([message(1), message(2, null)]),
    );
  });
});

describe('useTicketChat.syncFromPush', () => {
  beforeEach(() => {
    jest.useFakeTimers();
    api.fetchMessages.mockReset();
    api.fetchTicket.mockReset();
    api.fetchTicket.mockResolvedValue(ticket());
  });
  afterEach(() => jest.useRealTimers());

  it('after a reply push, keeps asking for newer messages until the reply is there', async () => {
    api.fetchMessages.mockResolvedValueOnce([message(1)]); // first load
    const get = await renderChat();
    expect(get().messages.map(m => m.id)).toEqual([1]);

    api.fetchMessages
      .mockResolvedValueOnce([]) // not saved/visible yet
      .mockResolvedValueOnce([])
      .mockResolvedValueOnce([message(2, 'hello from admin')]);
    await push(get, {
      reason: 'foreground',
      screen: 'ViewTicketScreen',
      item: { id: 5 },
      event: 'reply',
    });

    expect(get().messages.map(m => m.id)).toEqual([1, 2]);
    expect(api.fetchMessages).toHaveBeenCalledTimes(4); // 1 load + 3 polls, then it stops
    expect(api.fetchMessages).toHaveBeenLastCalledWith(5, 1);
  });

  it('ignores a push about another ticket', async () => {
    api.fetchMessages.mockResolvedValue([message(1)]);
    const get = await renderChat();
    api.fetchMessages.mockClear();
    await push(get, {
      reason: 'foreground',
      screen: 'ViewTicketScreen',
      item: { id: 99 },
      event: 'reply',
    });
    expect(api.fetchMessages).not.toHaveBeenCalled();
  });

  it('after an edit push, reloads until the text actually changed', async () => {
    api.fetchMessages.mockResolvedValueOnce([message(1, 'old')]);
    const get = await renderChat();

    api.fetchMessages
      .mockResolvedValueOnce([message(1, 'old')])
      .mockResolvedValueOnce([message(1, 'fixed', 'now')]);
    await push(get, {
      reason: 'foreground',
      screen: 'ViewTicketScreen',
      item: { id: 5 },
      event: 'edited',
    });

    expect(get().messages[0].body).toBe('fixed');
  });

  it('after a deleted push, shows the message as removed', async () => {
    api.fetchMessages.mockResolvedValueOnce([message(1), message(2)]);
    const get = await renderChat();

    api.fetchMessages.mockResolvedValueOnce([message(1), message(2, null)]);
    await push(get, {
      reason: 'foreground',
      screen: 'ViewTicketScreen',
      item: { id: 5 },
      event: 'deleted',
    });

    expect(get().messages[1].isDeleted).toBe(true);
  });

  it('after a closed push, reloads until the ticket reads closed', async () => {
    api.fetchMessages.mockResolvedValue([message(1)]);
    const get = await renderChat();

    api.fetchTicket
      .mockResolvedValueOnce(ticket('open'))
      .mockResolvedValueOnce(ticket('closed'));
    await push(get, {
      reason: 'foreground',
      screen: 'ViewTicketScreen',
      item: { id: 5 },
      event: 'closed',
    });

    expect(get().ticket.status).toBe('closed');
  });

  it('on returning to the app, does one full reload', async () => {
    api.fetchMessages.mockResolvedValueOnce([message(1)]);
    const get = await renderChat();

    api.fetchMessages.mockResolvedValueOnce([message(1), message(2)]);
    await push(get, { reason: 'resume' });

    expect(get().messages.map(m => m.id)).toEqual([1, 2]);
  });

  it('gives up after a bounded number of tries when nothing new ever arrives', async () => {
    api.fetchMessages.mockResolvedValue([message(1)]);
    const get = await renderChat();
    api.fetchMessages.mockClear();
    api.fetchMessages.mockResolvedValue([]);
    await push(get, {
      reason: 'foreground',
      screen: 'ViewTicketScreen',
      item: { id: 5 },
      event: 'reply',
    });
    expect(api.fetchMessages).toHaveBeenCalledTimes(5);
  });
});
