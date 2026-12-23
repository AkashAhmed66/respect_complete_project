<?php

namespace App\Exports;

use App\Exports\Sheets\ReportSheet;
use App\Models\Happiness;
use App\Services\Analytics\SurveyReport;
use App\Support\Tasks\QueuedExport;
use App\Support\Tasks\TaskProgress;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * The satisfaction survey report as an Excel workbook: a summary, every question with each option counted, participation
 * by department and new respondents per day. The numbers come from App\Services\Analytics\SurveyReport, the same as the
 * page and the PDF. Counting is done by the database, so a survey with hundreds of thousands of answers costs the same
 * as a small one. Only totals are written: no one's own answer.
 */
class SurveyReportExport implements QueuedExport, WithMultipleSheets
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

    /** @return list<ReportSheet> */
    public function sheets(): array
    {
        $this->progress?->stage('Counting the answers', 20);
        $report = app(SurveyReport::class)->build($this->survey);
        $this->progress?->stage('Building the workbook', 70);

        $title = $report['survey']['title'];
        $subtitle = 'Satisfaction survey report · generated '.$report['generated_at'];

        return [
            $this->summary($report, $title, $subtitle),
            $this->questions($report, $title, $subtitle),
            $this->departments($report, $title, $subtitle),
            $this->timeline($report, $title, $subtitle),
        ];
    }

    private function summary(array $report, string $title, string $subtitle): ReportSheet
    {
        $s = $report['survey'];
        $t = $report['totals'];
        $rows = [
            [],
            ['Survey'],
            ['Title', $s['title']],
            ['Category', $s['category'] ?: '—'],
            ['Status', $s['status']['label']],
            ['Published', $s['published_at'] ?: '—'],
            ['Closes', $s['ends_at'] ?: 'No end date'],
            ['Sent to', $s['audience']],
            ['Sent by', $s['from_super_admin'] ? 'Super Admin' : 'Factory'],
            [],
            ['Participation'],
            ['Workers it was sent to', $t['invited']],
            ['Workers who answered', $t['respondents']],
            ['Response rate', $t['response_rate'] === null ? '—' : $t['response_rate'] / 100],
            ['Have not answered yet', $t['not_responded']],
            ['Questions', $t['questions']],
            ['Answers recorded', $t['answers']],
            ['First answer', $t['first_response'] ?: '—'],
            ['Last answer', $t['last_response'] ?: '—'],
            [],
            ['Answers are anonymous: this report only shows totals.'],
        ];

        // Row 16 is the response rate (rows start at sheet row 3).
        return new ReportSheet('Summary', $title, $subtitle, $rows, [], [4, 13], ['B16']);
    }

    private function questions(array $report, string $title, string $subtitle): ReportSheet
    {
        $rows = [[], ['#', 'Question / answer', 'Answers', '% of answers']];
        $sections = [];
        foreach ($report['questions'] as $question) {
            $rows[] = [$question['number'], $question['text'], $question['answers'], null];
            $sections[] = count($rows) + 2;
            foreach ($question['options'] as $option) {
                $rows[] = ['', '   '.$option['label'], $option['count'], $option['percent'] / 100];
            }
            $rows[] = [];
        }
        if ($report['questions'] === []) {
            $rows[] = ['', 'This survey has no questions yet.'];
        }

        return new ReportSheet('Questions', $title, $subtitle, $rows, [4], $sections, ['D']);
    }

    private function departments(array $report, string $title, string $subtitle): ReportSheet
    {
        $rows = [[], ['Department', 'Sent to', 'Answered', 'Response rate']];
        foreach ($report['departments'] as $row) {
            $rows[] = [$row['name'], $row['invited'], $row['responded'], $row['rate'] === null ? null : $row['rate'] / 100];
        }
        $t = $report['totals'];
        $rows[] = ['Total', $t['invited'], $t['respondents'], $t['response_rate'] === null ? null : $t['response_rate'] / 100];

        return new ReportSheet('By department', $title, $subtitle, $rows, [4], [count($rows) + 2], ['D']);
    }

    private function timeline(array $report, string $title, string $subtitle): ReportSheet
    {
        $rows = [[], ['Date', 'New respondents', 'Total so far']];
        $running = 0;
        foreach ($report['timeline'] as $day) {
            $running += $day['respondents'];
            $rows[] = [$day['date'], $day['respondents'], $running];
        }

        return new ReportSheet('Daily responses', $title, $subtitle, $rows, [4]);
    }
}
