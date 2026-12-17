<?php

namespace Tests\Feature;

use App\Exports\SurveyReportExport;
use App\Models\Happiness;
use App\Models\HappyQuestions;
use App\Models\HappyResponses;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

/** Satisfaction survey questions with two to ten options. */
class SurveyQuestionOptionsTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    private int $survey;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
        $this->survey = $this->insertRow('happiness', ['title' => 'Canteen', 'factory_id' => $this->factory->id, 'date' => now()]);
    }

    private function save(array $options, int $id = -1)
    {
        $fields = [];
        foreach (array_values($options) as $index => $label) {
            $fields['option'.($index + 1)] = $label;
        }

        return $this->actingAs($this->factoryAdmin)->postJson('/happy-question-list', [
            'id' => $id, 'question' => 'How is the food?', 'happy_id' => $this->survey,
        ] + $fields);
    }

    private function question(): object
    {
        return DB::table('happy_questions')->where('happy_id', $this->survey)->latest('id')->first();
    }

    public function test_a_question_takes_up_to_ten_options_and_lists_them_in_order(): void
    {
        $labels = ['Excellent', 'Very good', 'Good', 'Fair', 'Poor', 'Very poor', 'Awful'];
        $this->save($labels)->assertOk()->assertExactJson(['Created']);

        $question = $this->question();
        $this->assertSame('Awful', $question->option7);
        $this->assertNull($question->option8);

        $this->actingAs($this->factoryAdmin)->getJson("/happy-question-list/{$this->survey}?".http_build_query($this->dataTable()))
            ->assertOk()
            ->assertJsonPath('data.0.options', array_combine(range(1, 7), $labels));

        $this->save(array_map(fn ($n) => "Option $n", range(1, 10)))->assertOk();
        $this->assertSame('Option 10', $this->question()->option10);
    }

    public function test_the_first_two_options_are_required(): void
    {
        $this->save(['Only one'])->assertUnprocessable()->assertJsonValidationErrors('option2');
        $this->save(['', 'Two', 'Three'])->assertUnprocessable()->assertJsonValidationErrors('option1');
    }

    public function test_removing_options_clears_them(): void
    {
        $this->save(['A', 'B', 'C', 'D', 'E', 'F'])->assertOk();
        $id = $this->question()->id;

        $this->save(['A', 'B', 'C'], $id)->assertOk()->assertExactJson(['Updated']);
        $question = $this->question();
        $this->assertSame(['C', null, null, null], [$question->option3, $question->option4, $question->option5, $question->option6]);
    }

    public function test_an_answered_question_can_gain_options_but_not_lose_them(): void
    {
        $this->save(['Good', 'Okay', 'Bad'])->assertOk();
        $id = $this->question()->id;
        $this->insertRow('happiness_responses', [
            'user_id' => $this->employee->id, 'factory_id' => $this->factory->id,
            'survey_id' => $this->survey, 'question_id' => $id, 'answer' => 3,
        ]);

        $this->save(['Good', 'Bad'], $id)->assertUnprocessable()->assertJsonValidationErrors('question');
        $this->assertSame('Bad', $this->question()->option3);

        $this->save(['Great', 'Okay', 'Bad', 'Terrible'], $id)->assertOk();
        $question = $this->question();
        $this->assertSame(['Great', 'Bad', 'Terrible'], [$question->option1, $question->option3, $question->option4]);
    }

    public function test_quiz_questions_keep_their_four_options(): void
    {
        $quiz = $this->insertRow('surveys', ['title' => 'Safety', 'author' => 'HR', 'factory_id' => $this->factory->id, 'date' => now()]);

        $this->actingAs($this->factoryAdmin)->postJson('/question-list', [
            'id' => -1, 'question' => 'Exit?', 'survey_id' => $quiz, 'answer' => 1,
            'option1' => 'Left', 'option2' => 'Right', 'option5' => 'Ignored',
        ])->assertOk();

        $this->assertSame('Right', DB::table('questions')->where('surveyId', $quiz)->value('option2'));
    }

    public function test_the_report_counts_answers_beyond_option_five(): void
    {
        $this->save(['1', '2', '3', '4', '5', 'Six', 'Seven'])->assertOk();
        $id = $this->question()->id;
        foreach ([7, 7, 6] as $answer) {
            $this->insertRow('happiness_responses', [
                'user_id' => $this->employee->id, 'factory_id' => $this->factory->id,
                'survey_id' => $this->survey, 'question_id' => $id, 'answer' => $answer,
            ]);
        }

        $html = (new SurveyReportExport(
            Happiness::query()->findOrFail($this->survey),
            HappyQuestions::query()->where('happy_id', $this->survey)->get(),
            HappyResponses::query()->where('survey_id', $this->survey)->get(),
        ))->view()->render();

        $this->assertStringContainsString('colspan="7"', $html);
        $this->assertMatchesRegularExpression('/Six.*Seven/s', $html);
        $this->assertMatchesRegularExpression('/>1<\/td>\s*<td[^>]*>2<\/td>\s*<\/tr>/', $html);
    }
}
