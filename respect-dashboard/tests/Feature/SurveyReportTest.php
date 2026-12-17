<?php

namespace Tests\Feature;

use App\Exports\SurveyReportExport;
use App\Models\Happiness;
use App\Models\HappyQuestions;
use App\Models\HappyResponses;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

class SurveyReportTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    private int $survey;

    private int $question;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();

        $this->survey = $this->insertRow('happiness', ['title' => 'Q4 survey', 'factory_id' => $this->factory->id, 'date' => now()]);
        // Option 3 is empty: answers keep their option numbers.
        $this->question = $this->insertRow('happy_questions', [
            'questions' => 'How safe do you feel?', 'option1' => 'Very', 'option2' => 'Somewhat',
            'option3' => null, 'option4' => 'Not at all', 'happy_id' => $this->survey,
        ]);
        foreach ([1, 4, 4] as $answer) {
            $this->insertRow('happiness_responses', [
                'user_id' => $this->employee->id, 'factory_id' => $this->factory->id,
                'survey_id' => $this->survey, 'question_id' => $this->question, 'answer' => $answer,
            ]);
        }
    }

    public function test_the_report_data_is_scoped_to_the_factory(): void
    {
        $this->actingAs($this->factoryAdmin)->getJson("/survey-report-data/{$this->survey}")
            ->assertOk()
            ->assertJsonCount(1, 'happy_questions')
            ->assertJsonCount(3, 'happy_question_response');

        $other = $this->makeUser(2, ['factory_id' => $this->otherFactory->id]);
        $this->actingAs($other)->getJson("/survey-report-data/{$this->survey}")->assertNotFound();
    }

    public function test_the_export_counts_answers_by_option_number(): void
    {
        $html = (new SurveyReportExport(
            Happiness::query()->findOrFail($this->survey),
            HappyQuestions::query()->where('happy_id', $this->survey)->get(),
            HappyResponses::query()->where('survey_id', $this->survey)->get(),
        ))->view()->render();

        // Columns: Very (1), Somewhat (0), Not at all (2).
        $this->assertMatchesRegularExpression('/Very.*Somewhat.*Not at all/s', $html);
        $this->assertMatchesRegularExpression('/>1<\/td>\s*<td[^>]*>0<\/td>\s*<td[^>]*>2<\/td>/', $html);

        $this->actingAs($this->factoryAdmin)->get("/survey-report/export/{$this->survey}")->assertOk()->assertDownload();
    }
}
