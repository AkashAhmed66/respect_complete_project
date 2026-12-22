<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\DB;

class HappinessSurveyTest extends ContentTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['respect.cache.content_ttl' => 0]);
    }

    private function survey(array $attributes = []): array
    {
        $id = $this->makeHappiness($attributes, [
            ['text' => 'Happy?'],
            ['text' => 'Paid fairly?', 'options' => ['yes', 'no', 'maybe']],
        ]);

        return [$id, DB::table('happy_questions')->where('happy_id', $id)->orderBy('id')->pluck('id')->all()];
    }

    private function answers(array $questionIds, array $options): array
    {
        return ['answers' => array_map(fn ($q, $o) => ['question_id' => $q, 'option' => $o], $questionIds, $options)];
    }

    public function test_requires_authentication(): void
    {
        $this->postJson('/api/v1/happiness-surveys/1/responses', [])->assertUnauthorized();
    }

    public function test_list_and_detail_shape(): void
    {
        $user = $this->makeUser();
        [$id, $qs] = $this->survey(['title' => 'Mood', 'endDate' => null]);

        $this->getJson('/api/v1/happiness-surveys', $this->bearer($user))->assertOk()->assertExactJson(['data' => [[
            'id' => $id, 'title' => 'Mood', 'published_at' => '2020-01-01T00:00:00+06:00', 'ends_at' => null,
            'image_url' => url('/images').'/happinesss.jpg', 'from_super_admin' => false, 'question_count' => 2, 'answered' => false,
        ]], 'meta' => ['per_page' => 20, 'has_more' => false, 'next_cursor' => null]]);

        $this->getJson("/api/v1/happiness-surveys/$id", $this->bearer($user))->assertOk()
            ->assertJsonPath('data.questions.1', ['id' => $qs[1], 'text' => 'Paid fairly?', 'options' => [
                ['value' => 1, 'label' => 'yes'], ['value' => 2, 'label' => 'no'], ['value' => 3, 'label' => 'maybe'],
            ]])
            ->assertJsonCount(5, 'data.questions.0.options');
    }

    public function test_questions_may_have_up_to_ten_options(): void
    {
        $user = $this->makeUser();
        $labels = ['One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten'];
        $id = $this->makeHappiness([], [['text' => 'Pick one', 'options' => $labels]]);
        $question = DB::table('happy_questions')->where('happy_id', $id)->value('id');

        $this->getJson("/api/v1/happiness-surveys/$id", $this->bearer($user))->assertOk()
            ->assertJsonPath('data.questions.0.options', array_map(fn ($label, $i) => ['value' => $i + 1, 'label' => $label], $labels, array_keys($labels)));

        $this->postJson("/api/v1/happiness-surveys/$id/responses", $this->answers([$question], [11]), $this->bearer($user))
            ->assertStatus(422)->assertJsonValidationErrors('answers.0.option');
        $this->postJson("/api/v1/happiness-surveys/$id/responses", $this->answers([$question], [10]), $this->bearer($user))
            ->assertCreated();
        $this->assertSame(10, (int) DB::table('happiness_responses')->value('answer'));
    }

    public function test_ended_hidden_unless_requested_and_invisible_is_404(): void
    {
        $factory = $this->makeFactory();
        $user = $this->makeUser(['department' => 'Production'], $factory);
        [$open] = $this->survey();
        [$ended] = $this->survey(['endDate' => '2021-01-01 00:00:00']);
        [$foreign] = $this->survey(['factory_id' => $this->makeFactory()->id, 'departments' => 'Production']);
        $headers = $this->bearer($user);

        $this->assertSame([$open], $this->getJson('/api/v1/happiness-surveys', $headers)->json('data.*.id'));
        $this->assertEqualsCanonicalizing([$open, $ended], $this->getJson('/api/v1/happiness-surveys?include_ended=1', $headers)->json('data.*.id'));
        $this->getJson("/api/v1/happiness-surveys/$ended", $headers)->assertOk();
        $this->getJson("/api/v1/happiness-surveys/$foreign", $headers)->assertNotFound();
        $this->postJson("/api/v1/happiness-surveys/$foreign/responses", $this->answers([1], [3]), $headers)->assertNotFound();
    }

    public function test_responses_are_stored_per_question_and_flag_answered(): void
    {
        $user = $this->makeUser();
        [$id, $qs] = $this->survey();
        $headers = $this->bearer($user);

        $this->postJson("/api/v1/happiness-surveys/$id/responses", $this->answers($qs, [5, 2]), $headers)
            ->assertCreated()->assertExactJson(['data' => ['recorded' => 2]]);

        $rows = DB::table('happiness_responses')->orderBy('question_id')->get();
        $this->assertCount(2, $rows);
        $this->assertSame([$qs[0], $qs[1]], $rows->pluck('question_id')->all());
        $this->assertSame([5, 2], $rows->pluck('answer')->all());
        $this->assertSame([$user->id, $user->id], $rows->pluck('user_id')->all());
        $this->assertSame([$user->factory_id, $user->factory_id], $rows->pluck('factory_id')->all());

        $this->getJson('/api/v1/happiness-surveys', $headers)->assertJsonPath('data.0.answered', true);
        $this->getJson("/api/v1/happiness-surveys/$id", $headers)->assertJsonPath('data.answered', true);
        $this->postJson("/api/v1/happiness-surveys/$id/responses", $this->answers($qs, [1, 1]), $headers)
            ->assertStatus(409)->assertJsonPath('code', 'already_submitted');
        $this->assertSame(2, DB::table('happiness_responses')->count());
    }

    public function test_answered_is_per_user(): void
    {
        $factory = $this->makeFactory();
        $a = $this->makeUser([], $factory);
        $b = $this->makeUser([], $factory);
        [$id, $qs] = $this->survey();

        $this->postJson("/api/v1/happiness-surveys/$id/responses", $this->answers($qs, [3, 3]), $this->bearer($a))->assertCreated();
        $this->getJson('/api/v1/happiness-surveys', $this->bearer($b))->assertJsonPath('data.0.answered', false);
    }

    public function test_validation_errors_store_nothing(): void
    {
        $user = $this->makeUser();
        [$id, $qs] = $this->survey();
        $headers = $this->bearer($user);
        $post = fn (array $body) => $this->postJson("/api/v1/happiness-surveys/$id/responses", $body, $headers)->assertStatus(422);

        $post([]);
        $post($this->answers([$qs[0]], [3]));                 // incomplete
        $post($this->answers([$qs[0], $qs[0]], [3, 3]));      // duplicate
        $post($this->answers([$qs[0], 999999], [3, 3]));      // unknown question
        $post($this->answers($qs, [0, 3]));
        $post($this->answers($qs, [6, 3]));
        $post($this->answers($qs, [3, 4]));                   // option 4 not offered on Q2
        $post(['answers' => [['question_id' => $qs[0], 'option' => 'x'], ['question_id' => $qs[1], 'option' => 1]]]);
        $this->assertSame(0, DB::table('happiness_responses')->count());
    }

    public function test_ended_survey_returns_409(): void
    {
        $user = $this->makeUser();
        [$id, $qs] = $this->survey(['endDate' => '2021-01-01 00:00:00']);

        $this->postJson("/api/v1/happiness-surveys/$id/responses", $this->answers($qs, [3, 3]), $this->bearer($user))
            ->assertStatus(409)->assertJsonPath('code', 'survey_ended');
    }

    public function test_idempotency_key_replays_the_original_response(): void
    {
        $user = $this->makeUser();
        [$id, $qs] = $this->survey();
        $headers = $this->bearer($user) + ['Idempotency-Key' => 'key-happy-0001'];

        $this->postJson("/api/v1/happiness-surveys/$id/responses", $this->answers($qs, [3, 3]), $headers)->assertCreated();
        $this->postJson("/api/v1/happiness-surveys/$id/responses", $this->answers($qs, [3, 3]), $headers)
            ->assertCreated()->assertHeader('Idempotency-Replayed', 'true')->assertExactJson(['data' => ['recorded' => 2]]);
        $this->assertSame(2, DB::table('happiness_responses')->count());
    }

    public function test_list_query_count_does_not_grow_with_rows(): void
    {
        $user = $this->makeUser();
        $headers = $this->bearer($user);
        $this->getJson('/api/v1/happiness-surveys', $headers); // authentication and the factory lookup happen once per request user
        $count = function () use ($headers) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson('/api/v1/happiness-surveys', $headers)->assertOk();

            return count(DB::getQueryLog());
        };

        for ($i = 0; $i < 3; $i++) {
            $this->survey();
        }
        $few = $count();
        for ($i = 0; $i < 27; $i++) {
            $this->survey();
        }
        $this->assertSame($few, $count());
    }
}
