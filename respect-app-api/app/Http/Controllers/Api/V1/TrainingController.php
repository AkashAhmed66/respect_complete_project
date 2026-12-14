<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListContentRequest;
use App\Services\Content\ContentFeed;
use App\Services\Content\ContentSeen;
use App\Services\Content\ContentType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TrainingController extends Controller
{
    public function __construct(
        private readonly ContentFeed $feed,
        private readonly ContentSeen $seen,
    ) {}

    public function index(ListContentRequest $request): JsonResponse
    {
        return response()->json($this->feed->page(ContentType::Training, $request->user(), $request->filters()));
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return response()->json(['data' => $this->feed->detail(ContentType::Training, $request->user(), $id)]);
    }

    public function seen(Request $request, int $id): Response
    {
        $this->seen->mark(ContentType::Training, $request->user(), $id);

        return response()->noContent();
    }
}
