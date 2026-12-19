import { useCallback, useEffect, useRef, useState } from 'react';
import {
  createActionKey,
  hasErrorCode,
  toApiError,
  ticketsApi,
  type ApiError,
} from '../../api';
import type { ApiErrorKind } from '../../api';
import { pushedItemId, type PushEvent } from '../../services/pushEvents';
import { retryUntil } from '../../utils/retryUntil';
import type { Ticket, TicketMessage } from '../../types/models';

/** Append `incoming` to `current`, oldest first, ignoring messages we already have. */
export function mergeMessages(
  current: TicketMessage[],
  incoming: TicketMessage[],
): TicketMessage[] {
  if (incoming.length === 0) {
    return current;
  }
  const byId = new Map(current.map(message => [message.id, message]));
  incoming.forEach(message => byId.set(message.id, message));
  return [...byId.values()].sort((a, b) => a.id - b.id);
}

/** What a change to an existing message looks like: its text, edit time and deletion flag, by id. */
export function messageFingerprint(messages: TicketMessage[]): string {
  return messages
    .map(
      m => `${m.id}:${m.isDeleted ? 1 : 0}:${m.editedAt ?? ''}:${m.body ?? ''}`,
    )
    .join('|');
}

export function useTicketChat(initialTicket: Ticket) {
  const ticketId = initialTicket.id;
  const [ticket, setTicket] = useState(initialTicket);
  const [messages, setMessages] = useState<TicketMessage[]>([]);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<ApiErrorKind | null>(null);
  const [sending, setSending] = useState(false);
  const [closedByServer, setClosedByServer] = useState(false);
  const mounted = useRef(true);
  const lastId = useRef<number | null>(null);
  const actionKey = useRef(createActionKey()).current;
  const messagesRef = useRef<TicketMessage[]>([]);
  messagesRef.current = messages;
  const syncRun = useRef(0);

  useEffect(() => {
    mounted.current = true;
    return () => {
      mounted.current = false;
    };
  }, []);

  const remember = useCallback((list: TicketMessage[]) => {
    lastId.current = list.length > 0 ? list[list.length - 1].id : null;
  }, []);

  /** Full reload (screen open, retry): every page of the chat, plus the ticket's latest status. */
  const reload = useCallback(async () => {
    try {
      const [list, latest] = await Promise.all([
        ticketsApi.fetchMessages(ticketId),
        ticketsApi.fetchTicket(ticketId).catch(() => null),
      ]);
      if (mounted.current) {
        const sorted = mergeMessages([], list);
        remember(sorted);
        setMessages(sorted);
        if (latest) {
          setTicket(latest);
        }
        setLoadError(null);
      }
    } catch (e) {
      if (mounted.current) {
        setLoadError(toApiError(e).kind);
      }
    } finally {
      if (mounted.current) {
        setLoading(false);
      }
    }
  }, [ticketId, remember]);

  useEffect(() => {
    reload();
  }, [reload]);

  /**
   * Cheap refresh after a push: fetch only messages newer than the last one and append them. Returns how many
   * arrived (throws when the server cannot be reached, so a caller can try again).
   */
  const poll = useCallback(async (): Promise<number> => {
    if (lastId.current === null) {
      // Nothing loaded yet (empty chat or first load still running): do a full reload.
      await reload();
      return messagesRef.current.length;
    }
    const fresh = await ticketsApi.fetchMessages(ticketId, lastId.current);
    if (mounted.current && fresh.length > 0) {
      setMessages(prev => {
        const next = mergeMessages(prev, fresh);
        remember(next);
        return next;
      });
    }
    return fresh.length;
  }, [ticketId, reload, remember]);

  /** Load the whole chat and the ticket again without the loading screen; throws when the server cannot be reached. */
  const reloadQuietly = useCallback(async (): Promise<{
    messages: TicketMessage[];
    ticket: Ticket | null;
  }> => {
    const [list, latest] = await Promise.all([
      ticketsApi.fetchMessages(ticketId),
      ticketsApi.fetchTicket(ticketId).catch(() => null),
    ]);
    const sorted = mergeMessages([], list);
    if (mounted.current) {
      remember(sorted);
      setMessages(sorted);
      if (latest) {
        setTicket(latest);
      }
      setLoadError(null);
    }
    return { messages: sorted, ticket: latest };
  }, [ticketId, remember]);

  /**
   * A push (or a return to the app) says the conversation changed. Keep asking the server until the change is
   * really there: a reply must bring a new message, closing must show the closed status, an edit or deletion must
   * change a message. Bounded, and a newer push takes over from a run that is still waiting.
   */
  const syncFromPush = useCallback(
    async (event: PushEvent) => {
      const about = pushedItemId(event);
      if (about !== undefined && about !== String(ticketId)) {
        return; // another conversation
      }
      const run = ++syncRun.current;
      const cancelled = () => run !== syncRun.current || !mounted.current;

      if (event.reason === 'resume') {
        // Anything may have changed while the app was away: one full reload.
        await retryUntil(async () => !!(await reloadQuietly()), {
          delays: [0],
          cancelled,
        });
      } else if (event.event === 'closed') {
        await retryUntil(
          async () => (await reloadQuietly()).ticket?.status === 'closed',
          { cancelled },
        );
      } else if (event.event === 'edited' || event.event === 'deleted') {
        const before = messageFingerprint(messagesRef.current);
        await retryUntil(
          async () =>
            messageFingerprint((await reloadQuietly()).messages) !== before,
          { cancelled },
        );
      } else {
        // A reply: a message newer than the last one we have.
        await retryUntil(async () => (await poll()) > 0, { cancelled });
      }
    },
    [ticketId, poll, reloadQuietly],
  );

  /** Resolves true when the message was sent; otherwise the `ApiError` that stopped it. */
  const send = useCallback(
    async (text: string): Promise<true | ApiError> => {
      setSending(true);
      try {
        const message = await ticketsApi.sendMessage(
          ticketId,
          text,
          actionKey.get(text),
        );
        actionKey.reset();
        if (mounted.current) {
          setMessages(prev => {
            const next = mergeMessages(prev, [message]);
            remember(next);
            return next;
          });
        }
        return true;
      } catch (e) {
        if (hasErrorCode(e, 'ticket_closed') && mounted.current) {
          setClosedByServer(true);
        }
        return toApiError(e);
      } finally {
        if (mounted.current) {
          setSending(false);
        }
      }
    },
    [ticketId, actionKey, remember],
  );

  const closed = closedByServer || ticket.status === 'closed';
  return {
    ticket,
    messages,
    loading,
    loadError,
    sending,
    closed,
    reload,
    poll,
    syncFromPush,
    send,
  };
}
