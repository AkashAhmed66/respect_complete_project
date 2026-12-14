<?php

namespace App\Services\Tickets;

use App\Exceptions\ApiException;
use App\Models\Ticket;
use App\Models\TicketResponse;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Support\Collection;

class TicketMessageService
{
    /** Upper bound for one polling response. */
    public const POLL_LIMIT = 200;

    public function paginate(Ticket $ticket, int $perPage): CursorPaginator
    {
        return $this->query($ticket)->cursorPaginate($perPage);
    }

    /** Messages newer than `$afterId`, oldest first. The client polls again from the last id it got. */
    public function after(Ticket $ticket, int $afterId): Collection
    {
        return $this->query($ticket)->where('id', '>', $afterId)->limit(self::POLL_LIMIT)->get();
    }

    public function post(Ticket $ticket, string $body): TicketResponse
    {
        if ($ticket->isClosed()) {
            throw ApiException::conflict('ticket_closed', 'This ticket is closed.');
        }

        return TicketResponse::create([
            'ticket_id' => $ticket->id,
            'from' => 'user',
            'response' => $body,
        ])->refresh();
    }

    private function query(Ticket $ticket)
    {
        return TicketResponse::query()
            ->select(['id', 'ticket_id', 'from', 'response', 'reply_to_id', 'is_deleted', 'edited_at', 'created_at', 'time'])
            ->where('ticket_id', $ticket->id)
            ->orderBy('id');
    }
}
