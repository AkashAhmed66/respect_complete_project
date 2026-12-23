<?php

namespace Tests\Feature;

use App\Models\Happiness;
use App\Services\Analytics\SurveyReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\Support\BackgroundTaskHelpers;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

class SurveyReportTest extends TestCase
{
    use BackgroundTaskHelpers, DashboardFixtures, RefreshDatabase;

    private int $survey;

    private int $question;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
        $this->useTaskDisk();

        // Sent to Production and Quality in the demo factory: the employee (Production) plus two more workers.
        $this->survey = $this->insertRow('happiness', [
            'title' => 'Q4 survey', 'factory_id' => $this->factory->id, 'departments' => 'Production, Quality',
            'date' => now()->subDays(3), 'endDate' => now()->addDays(5), 'category' => 'Safety',
        ]);
        $this->makeUser(3, ['factory_id' => $this->factory->id, 'department' => 'Production']);
        $quality = $this->makeUser(3, ['factory_id' => $this->factory->id, 'department' => 'Quality']);
        $this->makeUser(3, ['factory_id' => $this->factory->id, 'department' => 'Cutting']); // not sent to
        $this->makeUser(3, ['factory_id' => $this->otherFactory->id, 'department' => 'Production']); // another factory

        // Option 3 is empty: answers keep their option numbers.
        $this->question = $this->insertRow('happy_questions', [
            'questions' => 'How safe do you feel?', 'option1' => 'Very', 'option2' => 'Somewhat',
            'option3' => null, 'option4' => 'Not at all', 'happy_id' => $this->survey,
        ]);
        $this->insertRow('happy_questions', [
            'questions' => 'Is the canteen clean?', 'option1' => 'Yes', 'option2' => 'No', 'happy_id' => $this->survey,
        ]);
        foreach ([[$this->employee->id, 1, 2], [$this->employee->id, 4, 2], [$quality->id, 4, 0]] as [$user, $answer, $daysAgo]) {
            $this->insertRow('happiness_responses', [
                'user_id' => $user, 'factory_id' => $this->factory->id, 'survey_id' => $this->survey,
                'question_id' => $this->question, 'answer' => $answer, 'created_at' => now()->subDays($daysAgo),
            ]);
        }
    }

    private function report(): array
    {
        return app(SurveyReport::class)->build(Happiness::query()->findOrFail($this->survey));
    }

    public function test_participation_is_measured_against_the_workers_it_was_sent_to(): void
    {
        $report = $this->report();

        $this->assertSame('Q4 survey', $report['survey']['title']);
        $this->assertSame('open', $report['survey']['status']['key']);
        $this->assertSame('Demo Garments Ltd: Production, Quality', $report['survey']['audience']);
        $this->assertSame(3, $report['totals']['invited']); // two in Production, one in Quality
        $this->assertSame(2, $report['totals']['respondents']);
        $this->assertSame(66.7, $report['totals']['response_rate']);
        $this->assertSame(1, $report['totals']['not_responded']);
        $this->assertSame(2, $report['totals']['questions']);
        $this->assertSame(3, $report['totals']['answers']);
    }

    public function test_options_are_counted_by_option_number_and_empty_options_are_skipped(): void
    {
        [$first, $second] = $this->report()['questions'];

        $this->assertSame(['Very', 'Somewhat', 'Not at all'], array_column($first['options'], 'label'));
        $this->assertSame([1, 2, 4], array_column($first['options'], 'number'));
        $this->assertSame([1, 0, 2], array_column($first['options'], 'count'));
        $this->assertSame([33.3, 0.0, 66.7], array_column($first['options'], 'percent'));
        $this->assertSame(['label' => 'Not at all', 'percent' => 66.7], $first['leading']);
        $this->assertSame(2, $first['answered']);
        $this->assertSame(100.0, $first['answered_rate']);

        $this->assertSame(0, $second['answers']);
        $this->assertNull($second['leading']);
    }

    public function test_departments_and_the_daily_timeline(): void
    {
        $report = $this->report();

        $this->assertSame([
            ['name' => 'Production', 'invited' => 2, 'responded' => 1, 'rate' => 50.0],
            ['name' => 'Quality', 'invited' => 1, 'responded' => 1, 'rate' => 100.0],
        ], $report['departments']);

        // New respondents by the day of their first answer, with the quiet day in between filled in.
        $this->assertSame([1, 0, 1], array_column($report['timeline'], 'respondents'));
        $this->assertSame(now()->toDateString(), $report['timeline'][2]['date']);
    }

    public function test_a_survey_for_all_factories_is_sent_to_every_worker(): void
    {
        Happiness::query()->whereKey($this->survey)->update(['factory_id' => 0]);
        $report = $this->report();

        $this->assertSame('All factories', $report['survey']['audience']);
        $this->assertSame(5, $report['totals']['invited']); // every worker in a factory, admins excluded
    }

    public function test_the_page_shows_the_report_with_both_downloads(): void
    {
        $this->actingAs($this->factoryAdmin)->get("/survey-report/{$this->survey}")
            ->assertOk()
            ->assertSee('Q4 survey')
            ->assertSee('How safe do you feel?')
            ->assertSee('66.7%')
            ->assertSee('Download report')
            ->assertSee("/survey-report/export/{$this->survey}", false)
            ->assertSee("/survey-report/{$this->survey}/print", false);
    }

    public function test_the_report_data_and_print_view_are_scoped_to_the_factory(): void
    {
        $this->actingAs($this->factoryAdmin)->getJson("/survey-report-data/{$this->survey}")
            ->assertOk()
            ->assertJsonPath('totals.invited', 3)
            ->assertJsonPath('questions.0.options.2.count', 2)
            ->assertJsonCount(2, 'departments');

        $this->actingAs($this->factoryAdmin)->get("/survey-report/{$this->survey}/print")
            ->assertOk()
            ->assertSee('Satisfaction survey report')
            ->assertSee('Not at all')
            ->assertSee('window.print()', false);

        $other = $this->makeUser(2, ['factory_id' => $this->otherFactory->id]);
        $this->actingAs($other)->getJson("/survey-report-data/{$this->survey}")->assertNotFound();
        $this->actingAs($other)->get("/survey-report/{$this->survey}/print")->assertNotFound();
    }

    public function test_the_workbook_has_a_summary_questions_departments_and_days(): void
    {
        $this->actingAs($this->factoryAdmin);
        $task = $this->startedTask($this->getJson("/survey-report/export/{$this->survey}"));
        $this->assertStringEndsWith('.xlsx', $task->output_path);
        /** @var Spreadsheet $book */
        $book = IOFactory::load(Storage::disk('tasks')->path($task->output_path));

        $this->assertSame(['Summary', 'Questions', 'By department', 'Daily responses'], $book->getSheetNames());

        $summary = $book->getSheetByName('Summary');
        $this->assertSame('Q4 survey', $summary->getCell('A1')->getValue());
        $this->assertSame(3, (int) $summary->getCell('B14')->getValue());
        $this->assertEqualsWithDelta(0.667, (float) $summary->getCell('B16')->getValue(), 0.0001);

        // Question 1, then its options: Very 1, Somewhat 0, Not at all 2.
        $questions = $book->getSheetByName('Questions')->toArray(null, false, false);
        $this->assertSame('How safe do you feel?', $questions[4][1]);
        $this->assertSame([1, 0, 2], array_map('intval', array_column(array_slice($questions, 5, 3), 2)));

        $departments = $book->getSheetByName('By department')->toArray(null, false, false);
        $this->assertSame(['Production', 2, 1], array_slice($departments[4], 0, 3));
        $this->assertSame(['Total', 3, 2], array_slice($departments[6], 0, 3));
    }
}
