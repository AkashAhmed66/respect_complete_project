<?php

namespace App\Http\Controllers\Content;

use App\Exports\SurveyReportExport;
use App\Http\Controllers\Controller;
use App\Models\Happiness;
use App\Services\Analytics\SurveyReport;
use App\Services\Tasks\TaskLauncher;
use App\Support\Tenancy\FactoryContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Results of a satisfaction survey: the report page, the same numbers as JSON, a printable version (saved as PDF from the
 * browser, which also gets Bangla and other scripts right) and an Excel workbook built in the background.
 */
class SurveyReportController extends Controller
{
    public function __construct(
        private readonly FactoryContext $context,
        private readonly TaskLauncher $tasks,
        private readonly SurveyReport $reports,
    ) {}

    public function index(int $id): View
    {
        $survey = $this->find($id);

        return view('content.survey.survey-report', ['survey' => $survey, 'report' => $this->report($survey)]);
    }

    public function data(int $id): JsonResponse
    {
        return response()->json($this->report($this->find($id)));
    }

    /** A clean A4 page of the report, without the dashboard around it, ready to print or save as PDF. */
    public function print(int $id): View
    {
        $survey = $this->find($id);

        return view('content.survey.survey-report-print', ['report' => $this->report($survey)]);
    }

    public function export(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $survey = $this->find($id);

        return $this->tasks->export(
            $request, 'survey-report.export', 'Survey report: '.$survey->title,
            'survey-report-'.(str($survey->title)->slug('-')->limit(60, '')->value() ?: $survey->id).'.xlsx',
            SurveyReportExport::class,
            ['survey_id' => $survey->id],
            1,
        );
    }

    private function report(Happiness $survey): array
    {
        return $this->reports->build($survey, $this->context->now());
    }

    private function find(int $id): Happiness
    {
        return $this->context->scopeContent(Happiness::query())->findOrFail($id);
    }
}
