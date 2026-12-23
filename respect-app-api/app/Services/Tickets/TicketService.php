<?php

namespace App\Services\Tickets;

use App\Exceptions\ApiException;
use App\Models\Ticket;
use App\Models\TicketResponse;
use App\Models\User;
use App\Support\ImageStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

class TicketService
{
    /** Newest first. `last_message_at` is one correlated subquery per page, not a query per ticket. */
    public function paginateFor(User $user, int $perPage): CursorPaginator
    {
        $lastMessage = DB::table('ticket_responses')
            ->selectRaw('COALESCE(created_at, `time`)')
            ->whereColumn('ticket_responses.ticket_id', 'tickets.id')
            ->orderByDesc('id')
            ->limit(1);

        return Ticket::query()
            ->select(['id', 'topic', 'title', 'details', 'details_html', 'status', 'anonymus', 'imageUrl', 'ticket_number', 'created_at', 'by_platform'])
            ->selectSub($lastMessage, 'last_message_at')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->cursorPaginate($perPage);
    }

    /** A ticket that is not the caller's is indistinguishable from one that does not exist. */
    public function findFor(User $user, int $id): Ticket
    {
        return Ticket::query()->where('user_id', $user->id)->find($id)
            ?? throw ApiException::notFound('Ticket not found.');
    }

    /** @param array{topic:string, title:string, details:string, anonymous?:bool} $data */
    public function create(User $user, array $data, ?UploadedFile $image): Ticket
    {
        $stored = $image ? ImageStorage::store($image, 'ticket') : null;

        try {
            return DB::transaction(function () use ($user, $data, $stored) {
                $attributes = [
                    'topic' => $data['topic'],
                    'title' => $data['title'],
                    'details' => $data['details'],
                    'status' => Ticket::STATUS_OPEN,
                    'user_id' => $user->id,
                    'factory_id' => $user->factory_id,
                    'anonymus' => Ticket::anonymusFor((bool) ($data['anonymous'] ?? false)),
                ];
                // Without a file the column keeps its default placeholder, which the resource maps to null.
                if ($stored !== null) {
                    $attributes['imageUrl'] = $stored;
                }

                $ticket = Ticket::create($attributes);
                // The number is derived from the id, which only exists after the insert.
                $ticket->update(['ticket_number' => Ticket::numberFor($ticket->id)]);

                TicketResponse::create([
                    'ticket_id' => $ticket->id,
                    'from' => 'admin',
                    'response' => config('respect.tickets.auto_reply'),
                ]);

                // Reload so database defaults (placeholder image, timestamps) are present on the model.
                return $ticket->refresh();
            });
        } catch (Throwable $e) {
            if ($stored !== null) {
                File::delete(ImageStorage::directory().DIRECTORY_SEPARATOR.$stored);
            }
            throw $e;
        }
    }
}
