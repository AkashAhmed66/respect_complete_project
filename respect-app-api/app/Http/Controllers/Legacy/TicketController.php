<?php

namespace App\Http\Controllers\Legacy;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketResponse;
use App\Models\User;
use App\Services\Tickets\TicketMessageService;
use App\Services\Tickets\TicketService;
use App\Support\ImageStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Pre-v1 ticket endpoints (the user is named in the URL/body). New code uses /api/v1/tickets. */
class TicketController extends Controller
{
    private const LIMIT = 300;

    public function __construct(
        private readonly TicketService $tickets,
        private readonly TicketMessageService $messages,
    ) {}

    public function forUser(int $userId): JsonResponse
    {
        $rows = Ticket::where('user_id', $userId)->orderByDesc('id')->limit(self::LIMIT)->get()->reverse()->values();

        return response()->json($rows->all());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer'],
            // Old clients send the topic key; older data holds free text, so it is not an enum here.
            'topic' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:200'],
            'details' => ['required', 'string', 'max:4000'],
            'anonymus' => ['nullable', 'boolean'],
            'image' => ImageStorage::rules(),
        ]);

        $user = User::findOrFail($data['user_id']);
        $ticket = $this->tickets->create(
            $user,
            // Old clients send `anonymus` = 1 when the worker chose to disclose their identity.
            $data + ['anonymous' => ! ($data['anonymus'] ?? false)],
            $request->file('image'),
        );

        return response()->json($ticket->toArray());
    }

    public function messages(int $ticketId): JsonResponse
    {
        $rows = TicketResponse::where('ticket_id', $ticketId)->orderBy('id')->limit(500)->get();

        return response()->json($rows->all());
    }

    public function storeMessage(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ticket_id' => ['required', 'integer'],
            'response' => ['required', 'string', 'max:1000'],
        ]);

        $ticket = Ticket::findOrFail($data['ticket_id']);

        return response()->json($this->messages->post($ticket, $data['response'])->toArray());
    }
}
