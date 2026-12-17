<?php

namespace Tests\Feature\Legacy;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\Fixtures;
use Tests\TestCase;

/** Pins the JSON the already-installed (pre-v1) app versions rely on. */
class LegacyContractTest extends TestCase
{
    use DatabaseTransactions, Fixtures;

    public function test_routes_carry_deprecation_headers(): void
    {
        $factory = $this->makeFactory();

        $this->getJson("/api/notice/{$factory->id}")
            ->assertOk()->assertHeader('Deprecation', 'true')->assertHeader('Sunset');
    }

    public function test_legacy_routes_can_be_switched_off(): void
    {
        $this->assertTrue(config('respect.legacy.enabled'), 'enabled in the test environment');
        // The switch is evaluated when routes load (routes/api.php); this guards the flag exists and is wired.
        $this->assertStringContainsString('respect.legacy.enabled', file_get_contents(base_path('routes/api.php')));
    }

    public function test_login_returns_the_user_with_a_token_and_stores_the_push_token(): void
    {
        $user = $this->makeUser(['email' => 'old@example.test']);

        $this->postJson('/api/login', ['email' => 'old@example.test', 'password' => 'Secret#123', 'fcmToken' => 'fcm-1'])
            ->assertOk()
            ->assertJsonStructure(['id', 'name', 'email', 'factory_id', 'department', 'imageUrl', 'token'])
            ->assertJsonMissingPath('password')->assertJsonMissingPath('remember_token');

        $this->assertSame('fcm-1', $user->fresh()->fcm_token);
    }

    public function test_login_by_phone_and_failure_shape(): void
    {
        $user = $this->makeUser(['phone' => '01711111111']);

        $this->postJson('/api/login', ['phone' => '01711111111', 'password' => 'Secret#123'])->assertOk()->assertJsonPath('id', $user->id);
        $this->postJson('/api/login', ['phone' => '01711111111', 'password' => 'bad'])->assertUnauthorized()->assertExactJson(['error' => 'Unauthorized']);
    }

    public function test_content_lists_are_per_factory_plus_all_factories_oldest_first_and_unfiltered(): void
    {
        $mine = $this->makeFactory();
        $other = $this->makeFactory();
        $a = $this->makeContent('notices', ['factory_id' => $mine->id, 'title' => 'A', 'departments' => 'Sales']);
        $b = $this->makeContent('notices', ['factory_id' => 0, 'title' => 'B']);
        $this->makeContent('notices', ['factory_id' => $other->id, 'title' => 'C']);
        $d = $this->makeContent('notices', ['factory_id' => $mine->id, 'title' => 'D', 'date' => '2099-01-01 00:00:00']);

        $response = $this->getJson("/api/notice/{$mine->id}")->assertOk();

        // Old clients filter department/date themselves, so those rows are still returned.
        $this->assertSame([$a, $b, $d], collect($response->json())->pluck('id')->all());
        $response->assertJsonStructure([['id', 'title', 'description', 'date', 'imageUrl', 'author', 'factory_id', 'departments']]);
    }

    public function test_tips_nest_the_category_under_the_old_key(): void
    {
        $factory = $this->makeFactory();
        DB::table('tipscategories')->insert(['id' => 1, 'category' => 'Financial Literacy', 'logoUrl' => 'x.png']);
        $this->makeContent('tips', ['factory_id' => $factory->id, 'categoryId' => 1, 'link' => 'https://youtu.be/dQw4w9WgXcQ']);

        $this->getJson("/api/tips/{$factory->id}")
            ->assertOk()->assertJsonPath('0.tips_category.category', 'Financial Literacy')->assertJsonPath('0.categoryId', 1);
    }

    public function test_surveys_keep_the_answer_for_old_clients_and_happiness_uses_the_old_key(): void
    {
        $factory = $this->makeFactory();
        $this->makeSurvey(['factory_id' => $factory->id], [['text' => 'Q1', 'options' => ['a', 'b'], 'answer' => 2]]);
        $this->makeHappiness(['factory_id' => $factory->id], [['text' => 'H1']]);

        $this->getJson("/api/survey/{$factory->id}")
            ->assertOk()->assertJsonPath('0.questions.0.answer', 2)->assertJsonPath('0.questions.0.option1', 'a');
        $this->getJson("/api/happiness/{$factory->id}")
            ->assertOk()->assertJsonPath('0.happy_questions.0.questions', 'H1');
    }

    public function test_content_lists_are_capped(): void
    {
        $factory = $this->makeFactory();
        $rows = [];
        for ($i = 0; $i < 320; $i++) {
            $rows[] = ['title' => "n{$i}", 'description' => '', 'date' => '2020-01-01 00:00:00', 'author' => 'x', 'factory_id' => $factory->id];
        }
        DB::table('notices')->insert($rows);

        $ids = collect($this->getJson("/api/notice/{$factory->id}")->json())->pluck('id');

        $this->assertCount(300, $ids);
        $this->assertSame($ids->sort()->values()->all(), $ids->all(), 'oldest first');
    }

    public function test_seen_markers_are_idempotent_and_the_list_endpoints_no_longer_dump_tables(): void
    {
        $user = $this->makeUser();
        $payload = ['type' => 'notice', 'not_id' => 5, 'user_id' => $user->id];

        $this->postJson('/api/notification-queue', $payload)->assertOk()->assertSee('1');
        $this->postJson('/api/notification-queue', $payload)->assertOk();

        $this->assertSame(1, DB::table('notification_queues')->count());
        $this->getJson('/api/notification-queue')->assertOk()->assertExactJson([]);
        $this->getJson('/api/surveyResponse')->assertOk()->assertExactJson([]);
        $this->getJson('/api/happinessResponse')->assertOk()->assertExactJson([]);
        $this->postJson('/api/notification-queue', ['type' => 'bogus', 'not_id' => 1, 'user_id' => 1])->assertStatus(422);
    }

    public function test_badge_counts_and_the_flush_whitelist(): void
    {
        $user = $this->makeUser();
        DB::table('notification_counts')->insert(['user_id' => $user->id, 'factory_id' => 1, 'quiz_count' => 3, 'notice_count' => 2, 'more_count' => 2]);

        $this->getJson("/api/get-notification-count/userId/{$user->id}")->assertOk()->assertJsonPath('quiz_count', 3);

        $this->postJson('/api/flush-notification-count', ['user_id' => $user->id, 'factory_id' => 1, 'counter' => 'quiz_count'])
            ->assertOk()->assertJsonPath('message', 'Notification count updated successfully.');
        $row = DB::table('notification_counts')->where('user_id', $user->id)->first();
        $this->assertSame([0, 1, 2], [(int) $row->quiz_count, (int) $row->more_count, (int) $row->notice_count]);

        $this->postJson('/api/flush-notification-count', [
            'user_id' => $user->id, 'factory_id' => 1, 'counter' => 'notice_count = 0, password',
        ])->assertStatus(422);
    }

    public function test_counts_for_a_user_without_a_row_are_zeros_not_an_empty_body(): void
    {
        $this->getJson('/api/get-notification-count/userId/999999')->assertOk()->assertJsonPath('notice_count', 0);
    }

    public function test_survey_answered_check_uses_the_dollar_prefixed_url_and_submit_stores_one_score_row(): void
    {
        $user = $this->makeUser();
        $surveyId = $this->makeSurvey();

        $this->getJson("/api/surveyResponse/userId/\${$user->id}/surveyId/\${$surveyId}")->assertOk()->assertSee('0');

        $this->postJson('/api/surveyResponse', ['questions' => [[
            'user_id' => $user->id, 'factory_id' => $user->factory_id, 'survey_id' => $surveyId, 'answer' => 5,
        ]]])->assertOk();

        $this->getJson("/api/surveyResponse/userId/\${$user->id}/surveyId/\${$surveyId}")->assertOk()->assertSee('1');
        $this->assertNull(DB::table('survey_responses')->first()->question_id);
    }

    public function test_happiness_answered_check_and_submit(): void
    {
        $user = $this->makeUser();
        $happy = $this->makeHappiness([], [['text' => 'H1']]);
        $questionId = DB::table('happy_questions')->value('id');

        $this->postJson('/api/happyResponse', ['user_id' => $user->id, 'survey_id' => $happy])->assertOk()->assertSee('0');
        $this->postJson('/api/happinessResponse', ['questions' => [[
            'user_id' => $user->id, 'factory_id' => 1, 'survey_id' => $happy, 'question_id' => $questionId, 'answer' => 3,
        ]]])->assertOk();
        $this->postJson('/api/happyResponse', ['user_id' => $user->id, 'survey_id' => $happy])->assertOk()->assertSee('1');
    }

    public function test_change_password_returns_one_or_zero_like_before(): void
    {
        $user = $this->makeUser();
        $body = ['id' => $user->id, 'old' => 'Secret#123', 'pass' => 'Brand#New123', 'confirm' => 'Brand#New123'];

        $this->postJson('/api/change-pass', ['old' => 'wrong'] + $body)->assertOk()->assertSee('0');
        $this->postJson('/api/change-pass', $body)->assertOk()->assertSee('1');
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'Brand#New123'])->assertOk();
    }

    public function test_legacy_ticket_flow_creates_a_numbered_ticket_with_the_auto_reply(): void
    {
        $user = $this->makeUser();

        $created = $this->postJson('/api/tickets', [
            'topic' => 'WorkingHours', 'user_id' => $user->id, 'title' => 'T', 'details' => 'D',
            'factory_id' => 99999, 'anonymus' => 1,
        ])->assertOk()->assertJsonPath('status', 'open')->assertJsonPath('anonymus', true);

        $id = $created->json('id');
        $this->assertSame(\App\Models\Ticket::numberFor($id), $created->json('ticket_number'));
        // Old clients send `anonymus` = 1 for "disclose my identity": the same ticket is not anonymous in v1.
        $this->getJson("/api/v1/tickets/{$id}", $this->bearer($user))->assertOk()->assertJsonPath('data.anonymous', false);
        // The client-supplied factory is ignored: the ticket belongs to the user's own factory.
        $this->assertSame($user->factory_id, $created->json('factory_id'));

        $this->getJson("/api/tickets/{$user->id}")->assertOk()->assertJsonPath('0.id', $id);
        $this->getJson("/api/ticket-responses/{$id}")->assertOk()->assertJsonPath('0.from', 'admin');

        $this->postJson('/api/ticket-responses', ['ticket_id' => $id, 'response' => 'hello'])
            ->assertOk()->assertJsonPath('from', 'user');
        $this->getJson("/api/ticket-responses/{$id}")->assertJsonCount(2);
    }
}
