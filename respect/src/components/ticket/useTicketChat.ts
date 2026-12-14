import { useCallback, useEffect, useRef, useState } from 'react';
import {
  createActionKey,
  hasErrorCode,
  toApiError,
  ticketsApi,
  type ApiError,
} from '../../api';
import type { ApiErrorKind } from '../../api';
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

  useEffect(
    () => () => {
      mounted.current = false;
    },
    [],
  );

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

  /** Cheap refresh after a push: fetch only messages newer than the last one and append them. */
  const poll = useCallback(async () => {
    if (lastId.current === null) {
      // Nothing loaded yet (empty chat or first load still running): do a full reload.
      await reload();
      return;
    }
    try {
      const fresh = await ticketsApi.fetchMessages(ticketId, lastId.current);
      if (mounted.current && fresh.length > 0) {
        setMessages(prev => {
          const next = mergeMessages(prev, fresh);
          remember(next);
          return next;
        });
      }
    } catch {
      // Silent: the next push or a reopen of the screen catches up.
    }
  }, [ticketId, reload, remember]);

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
    send,
  };
}
