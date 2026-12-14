<?php

namespace App\Http\Controllers\Legacy;

use App\Http\Controllers\Controller;
use App\Models\Happiness;
use App\Models\Notice;
use App\Models\Survey;
use App\Models\Tip;
use App\Models\Training;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

/**
 * Pre-v1 content lists: everything for a factory (plus "all factories"), unfiltered, oldest first –
 * the old app filters by department and date itself. Capped so one request can no longer dump a table.
 */
class ContentController extends Controller
{
    private const LIMIT = 300;

    public function notices(int $factoryId): JsonResponse
    {
        return response()->json($this->forFactory(Notice::query(), $factoryId)->all());
    }

    public function trainings(int $factoryId): JsonResponse
    {
        return response()->json($this->forFactory(Training::query(), $factoryId)->all());
    }

    public function tips(int $factoryId): JsonResponse
    {
        $rows = $this->forFactory(Tip::query()->with('category'), $factoryId)
            ->map(function (Tip $tip) {
                $data = $tip->toArray();
                $data['tips_category'] = $data['category'] ?? null;
                unset($data['category']);

                return $data;
            });

        return response()->json($rows->all());
    }

    /** Old clients score quizzes themselves, so the correct `answer` is included (v1 never does this). */
    public function surveys(int $factoryId): JsonResponse
    {
        return response()->json($this->forFactory(Survey::query()->with('questions'), $factoryId)->all());
    }

    public function happiness(int $factoryId): JsonResponse
    {
        $rows = $this->forFactory(Happiness::query()->with('questions'), $factoryId)
            ->map(function (Happiness $happiness) {
                $data = $happiness->toArray();
                $data['happy_questions'] = $data['questions'] ?? [];
                unset($data['questions']);

                return $data;
            });

        return response()->json($rows->all());
    }

    private function forFactory(Builder $query, int $factoryId)
    {
        return $query
            ->where(fn (Builder $q) => $q->where('factory_id', $factoryId)->orWhere('factory_id', 0))
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get()
            ->reverse()
            ->values();
    }
}
