<?php

namespace App\Http\Controllers\Legacy;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Pre-v1 survey / satisfaction response endpoints (user identified by id in the body). */
class ResponseController extends Controller
{
    /** The old app downloaded the whole table to check "did this user answer?" – see NotificationController::index. */
    public function listAll(): JsonResponse
    {
        return response()->json([]);
    }

    /** `1` if the user already submitted this quiz. The `$` prefixes are part of the old route's URL. */
    public function surveyAnswered(int $userId, int $surveyId): int
    {
        return (int) DB::table('survey_responses')->where('user_id', $userId)->where('survey_id', $surveyId)->exists();
    }

    public function happinessAnswered(Request $request): int
    {
        $data = $request->validate(['user_id' => ['required', 'integer'], 'survey_id' => ['required', 'integer']]);

        return (int) DB::table('happiness_responses')->where($data)->exists();
    }

    public function storeSurvey(Request $request): int
    {
        $data = $request->validate([
            'questions' => ['required', 'array', 'min:1', 'max:200'],
            'questions.*.user_id' => ['required', 'integer'],
            'questions.*.factory_id' => ['required', 'integer'],
            'questions.*.survey_id' => ['required', 'integer'],
            'questions.*.answer' => ['required', 'integer'],
        ]);

        $now = now();
        DB::table('survey_responses')->insert(array_map(fn (array $row) => [
            'user_id' => $row['user_id'], 'factory_id' => $row['factory_id'], 'survey_id' => $row['survey_id'],
            'question_id' => null, 'answer' => $row['answer'], 'created_at' => $now, 'updated_at' => $now,
        ], $data['questions']));

        return 1;
    }

    public function storeHappiness(Request $request): int
    {
        $data = $request->validate([
            'questions' => ['required', 'array', 'min:1', 'max:200'],
            'questions.*.user_id' => ['required', 'integer'],
            'questions.*.factory_id' => ['required', 'integer'],
            'questions.*.survey_id' => ['required', 'integer'],
            'questions.*.question_id' => ['required', 'integer'],
            'questions.*.answer' => ['required', 'integer'],
        ]);

        $now = now();
        DB::table('happiness_responses')->insert(array_map(fn (array $row) => [
            'user_id' => $row['user_id'], 'factory_id' => $row['factory_id'], 'survey_id' => $row['survey_id'],
            'question_id' => $row['question_id'], 'answer' => $row['answer'], 'created_at' => $now, 'updated_at' => $now,
        ], $data['questions']));

        return 1;
    }
}
