<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreTicketRequest;
use App\Http\Resources\TicketResource;
use App\Services\Tickets\TicketService;
use App\Support\ApiPagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function __construct(private readonly TicketService $tickets) {}

    public function index(Request $request): JsonResponse
    {
        $page = $this->tickets->paginateFor($request->user(), ApiPagination::perPage($request));

        return ApiPagination::respond($page, TicketResource::class);
    }

    public function store(StoreTicketRequest $request): JsonResponse
    {
        $ticket = $this->tickets->create(
            $request->user(),
            ['anonymous' => $request->boolean('anonymous')] + $request->safe()->only(['topic', 'title', 'details']),
            $request->file('image'),
        );

        return (new TicketResource($ticket))->response()->setStatusCode(201);
    }

    public function show(Request $request, int $ticket): TicketResource
    {
        return new TicketResource($this->tickets->findFor($request->user(), $ticket));
    }
}
