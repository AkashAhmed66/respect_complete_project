<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

/** Quizzes and satisfaction surveys are saved as drafts and only announced when they are published. */
class DraftContentTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    private function quizPayload(): array
    {
        return ['id' => -1, 'title' => 'Safety quiz', 'author' => 'HR', 'endDate' => now()->addWeek()->format('Y-m-d'), 'departments' => 'Production'];
    }

    private function counter(string $column): int
    {
        return (int) DB::table('notification_counts')->where('user_id', $this->employee->id)->value($column);
    }

    private function addQuestion(int $quizId): void
    {
        DB::table('questions')->insert(['questions' => 'Q?', 'option1' => 'a', 'option2' => 'b', 'answer' => 1, 'surveyId' => $quizId]);
    }

    public function test_a_new_quiz_is_a_draft_nobody_is_told_about(): void
    {
        $this->push->shouldReceive('pushNotification')->never();

        $this->actingAs($this->factoryAdmin)->postJson('/survey-list', $this->quizPayload())->assertOk()->assertExactJson(['Created']);

        $this->assertSame(1, (int) DB::table('surveys')->value('draft'));
        $this->assertSame(0, DB::table('notification_counts')->count());
    }

    public function test_a_new_satisfaction_survey_is_a_draft_with_its_standard_questions(): void
    {
        $this->push->shouldReceive('pushNotification')->never();

        $this->actingAs($this->factoryAdmin)->postJson('/happiness-list', ['id' => -1, 'title' => 'Q4', 'departments' => 'Production'])->assertOk();

        $this->assertSame(1, (int) DB::table('happiness')->value('draft'));
        $this->assertGreaterThan(0, DB::table('happy_questions')->count());
        $this->assertSame(0, DB::table('notification_counts')->count());
    }

    public function test_editing_a_draft_keeps_it_a_draft(): void
    {
        $this->actingAs($this->factoryAdmin)->postJson('/survey-list', $this->quizPayload())->assertOk();
        $id = DB::table('surveys')->value('id');

        $this->actingAs($this->factoryAdmin)->postJson('/survey-list', ['id' => $id, 'title' => 'Renamed'] + $this->quizPayload())->assertExactJson(['Updated']);

        $this->assertSame(1, (int) DB::table('surveys')->value('draft'));
        $this->assertSame('Renamed', DB::table('surveys')->value('title'));
    }

    public function test_a_quiz_without_questions_cannot_be_published(): void
    {
        $this->actingAs($this->factoryAdmin)->postJson('/survey-list', $this->quizPayload())->assertOk();
        $id = DB::table('surveys')->value('id');

        $this->actingAs($this->factoryAdmin)->postJson("/survey-list/{$id}/publish")->assertUnprocessable()->assertJsonValidationErrors('draft');

        $this->assertSame(1, (int) DB::table('surveys')->value('draft'));
    }

    public function test_publishing_makes_it_live_and_announces_it_exactly_once(): void
    {
        $this->push->shouldReceive('pushNotification')->once();
        $this->actingAs($this->factoryAdmin)->postJson('/survey-list', $this->quizPayload())->assertOk();
        $id = DB::table('surveys')->value('id');
        $this->addQuestion($id);

        $this->actingAs($this->factoryAdmin)->postJson("/survey-list/{$id}/publish")->assertOk()->assertExactJson(['Published']);

        $this->assertSame(0, (int) DB::table('surveys')->value('draft'));
        $this->assertSame(1, $this->counter('quiz_count'));

        // A second click does not push or count again.
        $this->actingAs($this->factoryAdmin)->postJson("/survey-list/{$id}/publish")->assertOk()->assertExactJson(['Already live']);
        $this->assertSame(1, $this->counter('quiz_count'));
    }

    public function test_publishing_a_satisfaction_survey_announces_it(): void
    {
        $this->push->shouldReceive('pushNotification')->once();
        $this->actingAs($this->factoryAdmin)->postJson('/happiness-list', ['id' => -1, 'title' => 'Q4', 'departments' => 'Production'])->assertOk();
        $id = DB::table('happiness')->value('id');

        $this->actingAs($this->factoryAdmin)->postJson("/happiness-list/{$id}/publish")->assertExactJson(['Published']);

        $this->assertSame(0, (int) DB::table('happiness')->value('draft'));
        $this->assertSame(1, $this->counter('survey_count'));
    }

    public function test_deleting_a_draft_does_not_lower_anyones_badge(): void
    {
        DB::table('notification_counts')->insert(['user_id' => $this->employee->id, 'factory_id' => $this->factory->id, 'quiz_count' => 3, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($this->factoryAdmin)->postJson('/survey-list', $this->quizPayload())->assertOk();
        $id = DB::table('surveys')->value('id');

        $this->actingAs($this->factoryAdmin)->deleteJson("/survey-list/{$id}")->assertNoContent();

        $this->assertSame(3, $this->counter('quiz_count'));
    }

    public function test_only_the_owning_factory_can_publish_and_only_with_the_permission(): void
    {
        $this->actingAs($this->factoryAdmin)->postJson('/survey-list', $this->quizPayload())->assertOk();
        $id = DB::table('surveys')->value('id');
        $this->addQuestion($id);

        $other = $this->makeUser(2, ['factory_id' => $this->otherFactory->id, 'email' => 'other@test.test']);
        $this->actingAs($other)->postJson("/survey-list/{$id}/publish")->assertNotFound();
        $this->actingAs($this->inFactory($this->brand, $this->factory))->postJson("/survey-list/{$id}/publish")->assertForbidden();
        $this->assertSame(1, (int) DB::table('surveys')->value('draft'));
    }

    public function test_notices_still_publish_immediately(): void
    {
        $this->push->shouldReceive('pushNotification')->once();
        $this->actingAs($this->factoryAdmin)->postJson('/notice-list', ['id' => -1, 'title' => 'Hi', 'description' => 'x', 'author' => 'HR', 'departments' => 'Production'])->assertOk();

        $this->actingAs($this->factoryAdmin)->postJson('/notice-list/1/publish')->assertNotFound();
        $this->assertSame(1, $this->counter('notice_count'));
    }

    public function test_drafts_do_not_count_as_content_on_the_dashboard(): void
    {
        $this->actingAs($this->factoryAdmin)->postJson('/survey-list', $this->quizPayload())->assertOk();

        $stats = $this->actingAs($this->factoryAdmin)->getJson('/get-graph-data')->assertOk()->json();

        $this->assertSame(0, $stats['content']['Quizzes']);
        $this->assertNull($stats['latest']['quiz']);
    }
}
