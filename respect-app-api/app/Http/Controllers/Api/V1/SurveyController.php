<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListContentRequest;
use App\Http\Requests\Api\SubmitAnswersRequest;
use App\Services\Content\ContentFeed;
use App\Services\Content\ContentType;
use App\Services\Content\QuizAttemptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SurveyController extends Controller
{
    public function __construct(
        private readonly ContentFeed $feed,
        private readonly QuizAttemptService $attempts,
    ) {}

    public function index(ListContentRequest $request): JsonResponse
    {
        return response()->json($this->feed->page(ContentType::Survey, $request->user(), $request->filters()));
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return response()->json(['data' => $this->feed->detail(ContentType::Survey, $request->user(), $id)]);
    }

    public function attempt(SubmitAnswersRequest $request, int $id): JsonResponse
    {
        return response()->json($this->attempts->attempt($request->user(), $id, $request->answers()));
    }
}
