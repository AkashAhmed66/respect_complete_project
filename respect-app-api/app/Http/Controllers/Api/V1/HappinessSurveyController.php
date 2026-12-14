<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListContentRequest;
use App\Http\Requests\Api\SubmitAnswersRequest;
use App\Services\Content\ContentFeed;
use App\Services\Content\ContentType;
use App\Services\Content\HappinessResponseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HappinessSurveyController extends Controller
{
    public function __construct(
        private readonly ContentFeed $feed,
        private readonly HappinessResponseService $responses,
    ) {}

    public function index(ListContentRequest $request): JsonResponse
    {
        return response()->json($this->feed->page(ContentType::Happiness, $request->user(), $request->filters()));
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return response()->json(['data' => $this->feed->detail(ContentType::Happiness, $request->user(), $id)]);
    }

    public function respond(SubmitAnswersRequest $request, int $id): JsonResponse
    {
        $recorded = $this->responses->submit($request->user(), $id, $request->answers());

        return response()->json(['data' => ['recorded' => $recorded]], 201);
    }
}
