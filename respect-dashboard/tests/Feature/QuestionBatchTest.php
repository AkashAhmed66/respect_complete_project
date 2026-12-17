<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

/** Several questions saved in one go, for quizzes and satisfaction surveys. */
class QuestionBatchTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    private int $quiz;

    private int $survey;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
        $this->quiz = $this->insertRow('surveys', ['title' => 'Quiz', 'author' => 'HR', 'date' => now(), 'imageUrl' => 'survey.jpg', 'factory_id' => $this->factory->id, 'draft' => 1]);
        $this->survey = $this->insertRow('happiness', ['title' => 'Mood', 'date' => now(), 'factory_id' => $this->factory->id, 'draft' => 1]);
    }

    private function quizQuestions(): array
    {
        return [
            ['question' => 'Q1?', 'option1' => 'a', 'option2' => 'b', 'answer' => 2],
            ['question' => 'Q2?', 'option1' => 'x', 'option2' => 'y', 'option3' => 'z', 'answer' => 3],
        ];
    }

    public function test_several_quiz_questions_are_saved_together(): void
    {
        $this->actingAs($this->factoryAdmin)
            ->postJson('/question-list/batch', ['survey_id' => $this->quiz, 'questions' => $this->quizQuestions()])
            ->assertOk()->assertExactJson(['created' => 2]);

        $rows = DB::table('questions')->where('surveyId', $this->quiz)->orderBy('id')->get();
        $this->assertSame(['Q1?', 'Q2?'], $rows->pluck('questions')->all());
        $this->assertSame([2, 3], $rows->pluck('answer')->map(fn ($a) => (int) $a)->all());
        $this->assertNull($rows[0]->option3);
    }

    public function test_one_bad_question_saves_nothing(): void
    {
        $questions = $this->quizQuestions();
        $questions[1]['option3'] = '';
        $questions[1]['answer'] = 3; // points at an empty option

        $this->actingAs($this->factoryAdmin)
            ->postJson('/question-list/batch', ['survey_id' => $this->quiz, 'questions' => $questions])
            ->assertUnprocessable()->assertJsonValidationErrors('questions.1.answer');

        $this->assertSame(0, DB::table('questions')->where('surveyId', $this->quiz)->count());

        $questions[1] = ['question' => '', 'option1' => 'x', 'answer' => 1];
        $this->actingAs($this->factoryAdmin)
            ->postJson('/question-list/batch', ['survey_id' => $this->quiz, 'questions' => $questions])
            ->assertUnprocessable()->assertJsonValidationErrors(['questions.1.question', 'questions.1.option2']);
        $this->assertSame(0, DB::table('questions')->where('surveyId', $this->quiz)->count());
    }

    public function test_several_survey_questions_with_up_to_ten_options_are_saved_together(): void
    {
        $questions = [
            ['question' => 'Food?', 'option1' => 'Great', 'option2' => 'Poor'],
            ['question' => 'Pay?'] + array_combine(array_map(fn ($n) => 'option'.$n, range(1, 10)), array_map(fn ($n) => "Choice $n", range(1, 10))),
        ];

        $this->actingAs($this->factoryAdmin)
            ->postJson('/happy-question-list/batch', ['happy_id' => $this->survey, 'questions' => $questions])
            ->assertOk()->assertExactJson(['created' => 2]);

        $this->assertSame(2, DB::table('happy_questions')->where('happy_id', $this->survey)->count());
        $this->assertSame('Choice 10', DB::table('happy_questions')->where('questions', 'Pay?')->value('option10'));
    }

    public function test_a_batch_needs_a_question_and_stays_within_the_limit(): void
    {
        $this->actingAs($this->factoryAdmin)->postJson('/question-list/batch', ['survey_id' => $this->quiz, 'questions' => []])->assertUnprocessable();

        $many = array_fill(0, 51, ['question' => 'Q?', 'option1' => 'a', 'option2' => 'b', 'answer' => 1]);
        $this->actingAs($this->factoryAdmin)->postJson('/question-list/batch', ['survey_id' => $this->quiz, 'questions' => $many])->assertUnprocessable();
        $this->assertSame(0, DB::table('questions')->count());
    }

    public function test_questions_can_only_be_added_to_your_own_factorys_quiz_with_the_permission(): void
    {
        $other = $this->makeUser(2, ['factory_id' => $this->otherFactory->id, 'email' => 'other@test.test']);
        $this->actingAs($other)->postJson('/question-list/batch', ['survey_id' => $this->quiz, 'questions' => $this->quizQuestions()])->assertNotFound();
        $this->actingAs($this->inFactory($this->brand, $this->factory))
            ->postJson('/question-list/batch', ['survey_id' => $this->quiz, 'questions' => $this->quizQuestions()])->assertForbidden();
        $this->assertSame(0, DB::table('questions')->count());
    }

    public function test_editing_one_question_still_works_through_the_single_endpoint(): void
    {
        $id = $this->insertRow('questions', ['questions' => 'Old?', 'option1' => 'a', 'option2' => 'b', 'answer' => 1, 'surveyId' => $this->quiz]);

        $this->actingAs($this->factoryAdmin)
            ->postJson('/question-list', ['id' => $id, 'survey_id' => $this->quiz, 'question' => 'New?', 'option1' => 'a', 'option2' => 'b', 'answer' => 2])
            ->assertExactJson(['Updated']);

        $this->assertSame('New?', DB::table('questions')->where('id', $id)->value('questions'));
    }

    public function test_the_question_pages_know_whether_the_quiz_is_still_a_draft(): void
    {
        $this->actingAs($this->factoryAdmin)->get("/question-management/{$this->quiz}")->assertOk()->assertSee('This quiz is a draft')->assertSee('Publish quiz');
        DB::table('surveys')->where('id', $this->quiz)->update(['draft' => 0]);
        $this->actingAs($this->factoryAdmin)->get("/question-management/{$this->quiz}")->assertOk()->assertDontSee('This quiz is a draft');

        $this->actingAs($this->factoryAdmin)->get("/happy-question-management/{$this->survey}")->assertOk()->assertSee('This survey is a draft');
    }

    public function test_the_question_pages_use_the_editor_panel(): void
    {
        $this->actingAs($this->factoryAdmin)->get("/question-management/{$this->quiz}")->assertOk()
            ->assertSee('data-qe-kind="quiz"', false)
            ->assertSee('data-qe-many-url="'.route('question-list.store-many').'"', false)
            ->assertSee('data-qe-parent-id="'.$this->quiz.'"', false)
            ->assertSee('data-qe-add-question', false)
            ->assertSee('Quiz & Learn')
            ->assertDontSee('Quiz &amp;amp; Learn', false);

        $this->actingAs($this->factoryAdmin)->get("/happy-question-management/{$this->survey}")->assertOk()
            ->assertSee('data-qe-kind="survey"', false)
            ->assertSee('data-qe-many-url="'.route('happy-question-list.store-many').'"', false)
            ->assertSee('data-qe-add-option', false);

        // Without the manage permission there is no editor, only the list.
        $this->actingAs($this->inFactory($this->brand, $this->factory))->get("/question-management/{$this->quiz}")->assertOk()->assertDontSee('data-qe-kind', false);
    }
}
