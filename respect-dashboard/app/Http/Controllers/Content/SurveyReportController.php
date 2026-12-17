<?php

namespace App\Http\Controllers\Content;

use App\Exports\SurveyReportExport;
use App\Http\Controllers\Controller;
use App\Models\Happiness;
use App\Models\HappyQuestions;
use App\Models\HappyResponses;
use App\Models\User;
use App\Support\Tenancy\FactoryContext;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Results of a satisfaction survey: answers per question, as charts and as a spreadsheet. */
class SurveyReportController extends Controller
{
    public function __construct(private readonly FactoryContext $context) {}

    public function index(int $id): View
    {
        return view('content.survey.survey-report', ['survey' => $this->find($id)]);
    }

    public function data(int $id): JsonResponse
    {
        $survey = $this->find($id);

        return response()->json([
            'survey' => $survey,
            'happy_questions' => HappyQuestions::query()->where('happy_id', $survey->id)->get(),
            'happy_question_response' => HappyResponses::query()->where('survey_id', $survey->id)->get(),
            // At least 1, so the page never divides by zero.
            'user_count' => max(1, User::query()->factoryMembers()->where('factory_id', $survey->factory_id)->count()),
        ]);
    }

    public function export(int $id): BinaryFileResponse
    {
        $survey = $this->find($id);

        return Excel::download(
            new SurveyReportExport(
                $survey,
                HappyQuestions::query()->where('happy_id', $survey->id)->get(),
                HappyResponses::query()->where('survey_id', $survey->id)->get(),
            ),
            'survey-report-'.(str($survey->title)->slug('-')->limit(60, '')->value() ?: $survey->id).'.xlsx',
        );
    }

    private function find(int $id): Happiness
    {
        return $this->context->scope(Happiness::query())->findOrFail($id);
    }
}
