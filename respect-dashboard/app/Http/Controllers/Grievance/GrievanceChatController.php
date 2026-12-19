<?php

namespace App\Http\Controllers\Grievance;

use App\Http\Controllers\Controller;
use App\Models\Factory;
use App\Models\Ticket;
use App\Models\TicketResponse;
use App\Models\User;
use App\Services\FirebaseService;
use App\Services\Notifications\NotificationBadges;
use App\Support\Tenancy\FactoryContext;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

/** The conversation between a factory and the worker who raised a grievance. */
class GrievanceChatController extends Controller
{
    public function __construct(
        private readonly FactoryContext $context,
        private readonly FirebaseService $push,
        private readonly NotificationBadges $badges,
    ) {}

    /** How many messages one poll may return (a full catch-up after a long pause is still bounded). */
    private const POLL_LIMIT = 100;

    public function index(string $ticket): View
    {
        $ticket = $this->findTicket($this->decryptId($ticket));

        return view('content.apps.app-chat', [
            'ticket' => $ticket,
            'responses' => TicketResponse::with('replyTo')->where('ticket_id', $ticket->id)->orderBy('created_at')->orderBy('id')->get(),
            'employee' => User::query()->find($ticket->user_id),
            'time_zone' => $this->timezoneFor($ticket),
            'serverTime' => now()->toIso8601String(),
        ]);
    }

    /**
     * What changed in the conversation since the page last asked: messages after `after` (the newest id the page
     * has) and messages edited or deleted since `since` (a server time the page got from the previous answer).
     * The page polls this every few seconds instead of holding a websocket open.
     */
    public function messages(Request $request, string $ticket): JsonResponse
    {
        $input = $request->validate([
            'after' => ['nullable', 'integer', 'min:0'],
            'since' => ['nullable', 'date'],
        ]);
        $ticket = $this->findTicket($this->decryptId($ticket));
        $now = now();
        // Look a little before the last answer, so a message saved at the same moment is never missed.
        $since = isset($input['since']) ? Carbon::parse($input['since'])->subSeconds(2) : $now->copy()->subMinute();
        $after = (int) ($input['after'] ?? 0);
        $timezone = $this->timezoneFor($ticket);

        $changed = TicketResponse::with('replyTo')
            ->where('ticket_id', $ticket->id)
            ->where(fn ($q) => $q->where('id', '>', $after)->orWhere('updated_at', '>=', $since))
            ->orderBy('id')
            ->limit(self::POLL_LIMIT)
            ->get();

        return response()->json([
            'messages' => $changed->map(fn (TicketResponse $m) => [
                'id' => $m->id,
                'html' => view('content.apps.partials.chat-message', ['response' => $m, 'ticket' => $ticket, 'time_zone' => $timezone])->render(),
            ])->values(),
            'status' => $ticket->status,
            // Full page of changes: ask again at once instead of waiting for the next tick.
            'more' => $changed->count() >= self::POLL_LIMIT,
            'server_time' => $now->toIso8601String(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $input = $request->validate([
            'ticket_id' => ['required', 'integer'],
            'message' => ['required', 'string', 'max:1000'],
            'reply_to_id' => ['nullable', 'integer'],
        ]);

        $ticket = $this->findTicket($input['ticket_id']);
        abort_unless($ticket->status === 'open', 422, 'This ticket is closed.');

        $response = new TicketResponse;
        $response->response = $input['message'];
        $response->ticket_id = $ticket->id;
        $response->from = 'admin';
        // A reply can only quote a message of the same ticket.
        $response->reply_to_id = TicketResponse::query()
            ->where('ticket_id', $ticket->id)
            ->whereKey($input['reply_to_id'] ?? 0)
            ->value('id');
        $response->save();

        $this->tellWorker($ticket, FirebaseService::CHAT_REPLY, raiseBadge: true);

        return response()->json(['success' => true, 'html' => $this->messageHtml($response, $ticket)]);
    }

    public function update(Request $request): JsonResponse
    {
        $input = $request->validate([
            'message_id' => ['required', 'integer'],
            'message' => ['required', 'string', 'max:1000'],
        ]);
        [$response, $ticket] = $this->ownMessage($input['message_id']);

        $response->response = $input['message'];
        $response->edited_at = now();
        $response->save();

        $this->tellWorker($ticket, FirebaseService::CHAT_EDITED);

        return response()->json(['success' => true, 'html' => $this->messageHtml($response, $ticket)]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $input = $request->validate(['message_id' => ['required', 'integer']]);
        [$response, $ticket] = $this->ownMessage($input['message_id']);

        $response->response = TicketResponse::DELETED_TEXT;
        $response->is_deleted = true;
        $response->save();

        $this->tellWorker($ticket, FirebaseService::CHAT_DELETED);

        return response()->json(['success' => true, 'html' => $this->messageHtml($response, $ticket)]);
    }

    public function close(Request $request): RedirectResponse|JsonResponse
    {
        $input = $request->validate(['ticket_id' => ['required', 'integer']]);
        $ticket = $this->findTicket($input['ticket_id']);

        if ($ticket->status !== 'closed') {
            $ticket->status = 'closed';
            $ticket->save();
            $this->tellWorker($ticket, FirebaseService::CHAT_CLOSED, raiseBadge: true);
        }

        return $request->expectsJson()
            ? response()->json(['success' => true])
            : redirect()->route('ticket-management');
    }

    /**
     * The worker's app should show what changed: a push (a notification for replies and closing, silent for edits and
     * deletions) and, for the two they should notice, one more unread grievance badge.
     */
    private function tellWorker(Ticket $ticket, string $event, bool $raiseBadge = false): void
    {
        if ($raiseBadge && $ticket->user_id) {
            $this->badges->raiseFor('ticket_count', (int) $ticket->user_id, $ticket->factory_id ? (int) $ticket->factory_id : null);
        }
        $this->push->pushChat('ViewTicketScreen', $ticket, $event);
    }

    private function decryptId(string $encrypted): int
    {
        try {
            return (int) Crypt::decryptString($encrypted);
        } catch (DecryptException) {
            abort(404);
        }
    }

    private function findTicket(int|string $id): Ticket
    {
        return $this->context->scope(Ticket::query())->findOrFail($id);
    }

    /**
     * An admin message that may still be edited or deleted: on a ticket of the
     * current context, still open, not deleted already.
     *
     * @return array{0: TicketResponse, 1: Ticket}
     */
    private function ownMessage(int $messageId): array
    {
        $response = TicketResponse::query()->findOrFail($messageId);
        $ticket = $this->findTicket($response->ticket_id);
        abort_unless($response->from === 'admin' && ! $response->is_deleted, 403);
        abort_unless($ticket->status === 'open', 422, 'This ticket is closed.');

        return [$response, $ticket];
    }

    private function timezoneFor(Ticket $ticket): string
    {
        return Factory::query()->whereKey($ticket->factory_id)->value('time_zone') ?: 'Asia/Dhaka';
    }

    private function messageHtml(TicketResponse $response, Ticket $ticket): string
    {
        return view('content.apps.partials.chat-message', [
            'response' => $response->load('replyTo'),
            'ticket' => $ticket,
            'time_zone' => $this->timezoneFor($ticket),
        ])->render();
    }
}
