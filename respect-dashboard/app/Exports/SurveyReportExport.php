<?php

namespace App\Exports;

use App\Models\Happiness;
use App\Models\HappyQuestions;
use App\Models\HappyResponses;
use App\Support\Tasks\QueuedExport;
use App\Support\Tasks\TaskProgress;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * The satisfaction survey's report: for each question, how many people chose each option. The counts are added up
 * by the database (one grouped query), so a survey with hundreds of thousands of answers costs the same as a small one.
 */
class SurveyReportExport implements FromView, QueuedExport, ShouldAutoSize, WithTitle
{
    private ?TaskProgress $progress = null;

    public function __construct(private readonly Happiness $survey) {}

    public static function fromPayload(array $args): static
    {
        return new static(Happiness::query()->findOrFail($args['survey_id']));
    }

    public function reportTo(TaskProgress $progress): void
    {
        $this->progress = $progress;
    }

    public function view(): View
    {
        $this->progress?->stage('Counting the answers', 20);
        $questions = HappyQuestions::query()->where('happy_id', $this->survey->id)->get();

        // [question id][option number] => how many chose it.
        $tally = [];
        HappyResponses::query()->where('survey_id', $this->survey->id)
            ->selectRaw('question_id, answer, COUNT(*) AS total')->groupBy('question_id', 'answer')
            ->toBase()->get()
            ->each(function ($row) use (&$tally) {
                $tally[(int) $row->question_id][(int) $row->answer] = (int) $row->total;
            });

        $this->progress?->stage('Building the report', 60);

        return view('exports.survey-report', ['survey' => $this->survey, 'questions' => $questions, 'tally' => $tally]);
    }

    public function title(): string
    {
        return $this->survey->title;
    }
}
