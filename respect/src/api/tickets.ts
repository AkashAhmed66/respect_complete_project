import { http } from './client';
import { pageKey, save, shared } from '../cache/contentCache';
import { idempotencyHeaders } from './idempotency';
import { mapMessage, mapPage, mapTicket, unwrapResource } from './mappers';
import { FIRST_PAGE_REUSE_MS, type Cursor } from './content';
import type { LocalFile } from './me';
import type { MessageDto, PageDto, TicketDto } from './dto';
import type { ID, Page, Ticket, TicketMessage } from '../types/models';

/** Where the grievance list's first page is saved. */
export const TICKETS_PAGE_KEY = pageKey('/tickets');

export async function fetchTickets(
  cursor?: Cursor,
  perPage?: number,
): Promise<Page<Ticket>> {
  const params: Record<string, string | number> = {};
  if (cursor) {
    params.cursor = cursor;
  }
  if (perPage) {
    params.per_page = perPage;
  }
  const request = async () => {
    const { data } = await http.get<PageDto<TicketDto>>(
      '/tickets',
      Object.keys(params).length > 0 ? { params } : undefined,
    );
    return mapPage(data, mapTicket);
  };
  if (cursor) {
    return request();
  }
  const key = pageKey('/tickets', perPage);
  return shared(
    key,
    async () => {
      const page = await request();
      save(key, page);
      return page;
    },
    FIRST_PAGE_REUSE_MS,
  );
}

export async function fetchTicket(id: ID): Promise<Ticket> {
  const { data } = await http.get<TicketDto | { data: TicketDto }>(
    `/tickets/${id}`,
  );
  return mapTicket(unwrapResource(data));
}

export interface CreateTicketInput {
  topic: string;
  title: string;
  details: string;
  anonymous: boolean;
  image?: LocalFile | null;
}

/** Creates a ticket (JSON, or multipart when there is an image). `422` carries field errors. */
export async function createTicket(
  input: CreateTicketInput,
  idempotencyKey?: string,
): Promise<Ticket> {
  const config = idempotencyHeaders(idempotencyKey);

  if (!input.image) {
    const { data } = await http.post<TicketDto | { data: TicketDto }>(
      '/tickets',
      {
        topic: input.topic,
        title: input.title,
        details: input.details,
        anonymous: input.anonymous,
      },
      config,
    );
    return mapTicket(unwrapResource(data));
  }

  const form = new FormData();
  form.append('topic', input.topic);
  form.append('title', input.title);
  form.append('details', input.details);
  form.append('anonymous', input.anonymous ? '1' : '0');
  form.append('image', input.image as unknown as Blob);
  const { data } = await http.post<TicketDto | { data: TicketDto }>(
    '/tickets',
    form,
    {
      headers: { ...config.headers, 'Content-Type': 'multipart/form-data' },
    },
  );
  return mapTicket(unwrapResource(data));
}

/** Safety cap so a misbehaving server cannot make us loop forever. */
const MAX_MESSAGE_PAGES = 20;

/**
 * The ticket's chat, oldest first. Without `afterId` every page is loaded (full reload); with
 * `afterId` only newer messages come back (cheap polling).
 */
export async function fetchMessages(
  ticketId: ID,
  afterId?: ID | null,
): Promise<TicketMessage[]> {
  const messages: TicketMessage[] = [];
  let cursor: string | null = null;
  for (let pageNumber = 0; pageNumber < MAX_MESSAGE_PAGES; pageNumber++) {
    const params: Record<string, string | number> = {};
    if (afterId != null) params.after_id = afterId;
    if (cursor) params.cursor = cursor;
    const { data }: { data: PageDto<MessageDto> } = await http.get(
      `/tickets/${ticketId}/messages`,
      {
        params,
      },
    );
    const page = mapPage(data, mapMessage);
    messages.push(...page.items);
    if (!page.nextCursor) {
      break;
    }
    cursor = page.nextCursor;
  }
  return messages;
}

/** Errors: `409 ticket_closed`, `422`. */
export async function sendMessage(
  ticketId: ID,
  body: string,
  idempotencyKey?: string,
): Promise<TicketMessage> {
  const { data } = await http.post<MessageDto | { data: MessageDto }>(
    `/tickets/${ticketId}/messages`,
    { body },
    idempotencyHeaders(idempotencyKey),
  );
  return mapMessage(unwrapResource(data));
}
