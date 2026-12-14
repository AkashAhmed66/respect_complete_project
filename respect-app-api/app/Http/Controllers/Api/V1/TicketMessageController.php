<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListTicketMessagesRequest;
use App\Http\Requests\Api\StoreTicketMessageRequest;
use App\Http\Resources\TicketMessageResource;
use App\Services\Tickets\TicketMessageService;
use App\Services\Tickets\TicketService;
use App\Support\ApiPagination;
use Illuminate\Http\JsonResponse;

class TicketMessageController extends Controller
{
    public function __construct(
        private readonly TicketService $tickets,
        private readonly TicketMessageService $messages,
    ) {}

    public function index(ListTicketMessagesRequest $request, int $ticket): JsonResponse
    {
        $ticket = $this->tickets->findFor($request->user(), $ticket);

        if ($request->filled('after_id')) {
            $items = $this->messages->after($ticket, $request->integer('after_id'));

            return response()->json([
                'data' => TicketMessageResource::collection($items)->resolve(),
                'meta' => ['per_page' => TicketMessageService::POLL_LIMIT, 'has_more' => false, 'next_cursor' => null],
            ]);
        }

        return ApiPagination::respond(
            $this->messages->paginate($ticket, ApiPagination::perPage($request)),
            TicketMessageResource::class,
        );
    }

    public function store(StoreTicketMessageRequest $request, int $ticket): JsonResponse
    {
        $ticket = $this->tickets->findFor($request->user(), $ticket);
        $message = $this->messages->post($ticket, $request->validated('body'));

        return (new TicketMessageResource($message))->response()->setStatusCode(201);
    }
}
