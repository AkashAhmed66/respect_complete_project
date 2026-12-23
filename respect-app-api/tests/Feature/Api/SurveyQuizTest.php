<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\DB;

class SurveyQuizTest extends ContentTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['respect.cache.content_ttl' => 0]);
    }

    private function quiz(array $attributes = []): array
    {
        $id = $this->makeSurvey($attributes, [
            ['text' => 'Q1', 'options' => ['a', 'b', 'c'], 'answer' => 2],
            ['text' => 'Q2', 'options' => ['x', 'y'], 'answer' => 1],
        ]);

        return [$id, DB::table('questions')->where('surveyId', $id)->orderBy('id')->pluck('id')->all()];
    }

    private function answers(array $questionIds, array $options): array
    {
        return ['answers' => array_map(fn ($q, $o) => ['question_id' => $q, 'option' => $o], $questionIds, $options)];
    }

    public function test_list_and_detail_shape_and_no_correct_answer_leak(): void
    {
        $factory = $this->makeFactory();
        $user = $this->makeUser([], $factory);
        [$id, $qs] = $this->quiz(['title' => 'Safety', 'endDate' => '2099-01-01 12:00:00']);

        $this->getJson('/api/v1/surveys', $this->bearer($user))->assertOk()->assertExactJson(['data' => [[
            'id' => $id, 'title' => 'Safety', 'published_at' => '2020-01-01T00:00:00+06:00', 'ends_at' => '2099-01-01T12:00:00+06:00',
            'image_url' => url('/images').'/survey.jpg', 'author' => 'HR', 'from_super_admin' => false, 'question_count' => 2, 'answered' => false,
        ]], 'meta' => ['per_page' => 20, 'has_more' => false, 'next_cursor' => null]]);

        $res = $this->getJson("/api/v1/surveys/$id", $this->bearer($user))->assertOk();
        $res->assertJsonPath('data.question_count', 2)->assertJsonPath('data.questions.0', [
            'id' => $qs[0], 'text' => 'Q1', 'options' => [['value' => 1, 'label' => 'a'], ['value' => 2, 'label' => 'b'], ['value' => 3, 'label' => 'c']],
        ]);
        $this->assertStringNotContainsString('"answer"', $res->getContent());
    }

    public function test_ended_surveys_are_hidden_from_the_list_unless_requested_but_viewable_by_id(): void
    {
        $user = $this->makeUser();
        [$open] = $this->quiz();
        [$noEnd] = $this->quiz(['endDate' => null]);
        [$ended] = $this->quiz(['endDate' => '2021-01-01 00:00:00']);
        $headers = $this->bearer($user);

        $this->assertEqualsCanonicalizing([$open, $noEnd], $this->getJson('/api/v1/surveys', $headers)->json('data.*.id'));
        $this->assertEqualsCanonicalizing([$open, $noEnd, $ended], $this->getJson('/api/v1/surveys?include_ended=1', $headers)->json('data.*.id'));
        $this->getJson("/api/v1/surveys/$ended", $headers)->assertOk();
    }

    public function test_visibility_scoping_returns_404(): void
    {
        $factory = $this->makeFactory();
        $user = $this->makeUser(['department' => 'Production'], $factory);
        [$otherFactory] = $this->quiz(['factory_id' => $this->makeFactory()->id, 'departments' => 'Production']);
        [$otherDept] = $this->quiz(['factory_id' => $factory->id, 'departments' => 'HR']);
        [$future] = $this->quiz(['date' => now()->addDay()->toDateTimeString()]);
        $headers = $this->bearer($user);

        $this->assertSame([], $this->getJson('/api/v1/surveys?include_ended=1', $headers)->json('data'));
        foreach ([$otherFactory, $otherDept, $future] as $id) {
            $this->getJson("/api/v1/surveys/$id", $headers)->assertNotFound();
            $this->postJson("/api/v1/surveys/$id/attempts", ['answers' => [['question_id' => 1, 'option' => 1]]], $headers)->assertNotFound();
        }
    }

    public function test_perfect_attempt_is_scored_recorded_once_and_flags_answered(): void
    {
        $user = $this->makeUser();
        [$id, $qs] = $this->quiz();
        $headers = $this->bearer($user);

        $this->postJson("/api/v1/surveys/$id/attempts", $this->answers($qs, [2, 1]), $headers)
            ->assertOk()->assertExactJson([
                'score_percent' => 100, 'passed' => true, 'recorded' => true,
                'results' => [['question_id' => $qs[0], 'correct' => true], ['question_id' => $qs[1], 'correct' => true]],
            ]);

        $row = DB::table('survey_responses')->where('survey_id', $id)->get();
        $this->assertCount(1, $row);
        $this->assertEquals(
            ['user_id' => $user->id, 'factory_id' => $user->factory_id, 'question_id' => null, 'answer' => 2],
            ['user_id' => $row[0]->user_id, 'factory_id' => $row[0]->factory_id, 'question_id' => $row[0]->question_id, 'answer' => $row[0]->answer],
        );

        $this->postJson("/api/v1/surveys/$id/attempts", $this->answers($qs, [2, 1]), $headers)
            ->assertStatus(409)->assertJsonPath('code', 'already_submitted');
        $this->assertSame(1, DB::table('survey_responses')->count());
        $this->getJson('/api/v1/surveys', $headers)->assertJsonPath('data.0.answered', true);
        $this->getJson("/api/v1/surveys/$id", $headers)->assertJsonPath('data.answered', true);
    }

    public function test_imperfect_attempts_are_scored_not_recorded_and_repeatable(): void
    {
        $user = $this->makeUser();
        [$id, $qs] = $this->quiz();
        $headers = $this->bearer($user);

        $res = $this->postJson("/api/v1/surveys/$id/attempts", $this->answers($qs, [2, 2]), $headers)->assertOk();
        $res->assertJsonPath('score_percent', 50)->assertJsonPath('passed', false)->assertJsonPath('recorded', false)
            ->assertJsonPath('results', [['question_id' => $qs[0], 'correct' => true], ['question_id' => $qs[1], 'correct' => false]]);
        $this->postJson("/api/v1/surveys/$id/attempts", $this->answers($qs, [1, 2]), $headers)->assertOk()->assertJsonPath('score_percent', 0);
        $this->assertSame(0, DB::table('survey_responses')->count());

        $this->postJson("/api/v1/surveys/$id/attempts", $this->answers($qs, [2, 1]), $headers)->assertOk()->assertJsonPath('passed', true);
    }

    public function test_percentage_is_rounded_to_an_integer(): void
    {
        $user = $this->makeUser();
        $id = $this->makeSurvey([], array_fill(0, 3, ['options' => ['a', 'b'], 'answer' => 1]));
        $qs = DB::table('questions')->where('surveyId', $id)->pluck('id')->all();

        $this->postJson("/api/v1/surveys/$id/attempts", $this->answers($qs, [1, 2, 2]), $this->bearer($user))
            ->assertOk()->assertJsonPath('score_percent', 33);
    }

    public function test_invalid_answers_are_rejected_with_422(): void
    {
        $user = $this->makeUser();
        [$id, $qs] = $this->quiz();
        [, $foreign] = $this->quiz();
        $headers = $this->bearer($user);
        $post = fn (array $body) => $this->postJson("/api/v1/surveys/$id/attempts", $body, $headers)->assertStatus(422);

        $post([]);
        $post(['answers' => []]);
        $post(['answers' => 'x']);
        $post($this->answers([$qs[0]], [2]));                       // incomplete
        $post($this->answers([$qs[0], $qs[0]], [2, 2]));            // duplicate question
        $post($this->answers([$qs[0], $foreign[0]], [2, 1]));      // question of another survey
        $post($this->answers([$qs[0], 999999], [2, 1]));           // unknown question
        $post($this->answers($qs, [4, 1]));                        // option 4 does not exist on Q1
        $post($this->answers($qs, [2, 3]));                        // option 3 does not exist on Q2
        $post($this->answers($qs, [0, 1]));
        $post($this->answers($qs, [5, 1]));
        $post(['answers' => [['question_id' => $qs[0]], ['question_id' => $qs[1], 'option' => 'a']]]);
        $this->assertSame(0, DB::table('survey_responses')->count());
    }

    public function test_ended_survey_cannot_be_attempted(): void
    {
        $user = $this->makeUser();
        [$id, $qs] = $this->quiz(['endDate' => '2021-01-01 00:00:00']);

        $this->postJson("/api/v1/surveys/$id/attempts", $this->answers($qs, [2, 1]), $this->bearer($user))
            ->assertStatus(409)->assertJsonPath('code', 'survey_ended');
    }

    public function test_another_users_attempt_does_not_block_me_and_answered_is_per_user(): void
    {
        $factory = $this->makeFactory();
        $a = $this->makeUser([], $factory);
        $b = $this->makeUser([], $factory);
        [$id, $qs] = $this->quiz();

        $this->postJson("/api/v1/surveys/$id/attempts", $this->answers($qs, [2, 1]), $this->bearer($a))->assertOk();
        $this->postJson("/api/v1/surveys/$id/attempts", $this->answers($qs, [2, 1]), $this->bearer($b))->assertOk();
        $this->assertSame(2, DB::table('survey_responses')->count());
    }

    public function test_idempotency_key_replays_the_original_response(): void
    {
        $user = $this->makeUser();
        [$id, $qs] = $this->quiz();
        $headers = $this->bearer($user) + ['Idempotency-Key' => 'key-quiz-0001'];

        $first = $this->postJson("/api/v1/surveys/$id/attempts", $this->answers($qs, [2, 1]), $headers)->assertOk();
        $this->postJson("/api/v1/surveys/$id/attempts", $this->answers($qs, [2, 1]), $headers)
            ->assertOk()->assertHeader('Idempotency-Replayed', 'true')->assertExactJson($first->json());
        $this->assertSame(1, DB::table('survey_responses')->count());
    }

    public function test_the_unique_check_and_insert_run_under_a_row_lock_in_a_transaction(): void
    {
        $user = $this->makeUser();
        [$id, $qs] = $this->quiz();
        DB::enableQueryLog();

        $this->postJson("/api/v1/surveys/$id/attempts", $this->answers($qs, [2, 1]), $this->bearer($user))->assertOk();

        $sql = array_column(DB::getQueryLog(), 'query');
        $this->assertTrue(collect($sql)->contains(fn ($q) => str_contains($q, 'from `users`') && str_contains($q, 'for update')));
    }

    public function test_list_query_count_does_not_grow_with_rows(): void
    {
        $user = $this->makeUser();
        $headers = $this->bearer($user);
        $this->getJson('/api/v1/surveys', $headers); // authentication and the factory lookup happen once per request user
        $count = function () use ($headers) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson('/api/v1/surveys', $headers)->assertOk();

            return count(DB::getQueryLog());
        };

        for ($i = 0; $i < 3; $i++) {
            $this->quiz();
        }
        $few = $count();
        for ($i = 0; $i < 27; $i++) {
            $this->quiz();
        }
        $this->assertSame($few, $count());
    }
}
