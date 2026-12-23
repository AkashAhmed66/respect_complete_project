<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\DB;

/** Content a super admin sent to chosen factories and departments (factory_id -1 plus `content_targets` rows). */
class TargetedContentTest extends ContentTestCase
{
    use TicketFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        config(['respect.cache.content_ttl' => 0]);
    }

    private function target(string $table, int $contentId, int $factoryId, ?string $departments): void
    {
        DB::table('content_targets')->insert([
            'content_type' => $table, 'content_id' => $contentId, 'factory_id' => $factoryId, 'departments' => $departments,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function titles(string $path, $user): array
    {
        return collect($this->getJson("/api/v1/$path", $this->bearer($user))->assertOk()->json('data'))->pluck('title')->all();
    }

    public function test_a_worker_gets_what_was_sent_to_their_factory_and_department(): void
    {
        $demo = $this->makeFactory();
        $other = $this->makeFactory();
        $production = $this->makeUser(['department' => 'Production'], $demo);
        $finishing = $this->makeUser(['department' => 'Finishing'], $demo);
        $nobody = $this->makeUser(['department' => null], $demo);
        $outsider = $this->makeUser(['department' => 'Production'], $other);

        $notice = $this->makeContent('notices', ['title' => 'Head office', 'factory_id' => -1, 'departments' => null, 'by_platform' => 1]);
        $this->target('notices', $notice, $demo->id, 'Production,       Sewing');

        $this->assertSame(['Head office'], $this->titles('notices', $production));
        $this->assertSame([], $this->titles('notices', $finishing));  // another department of the same factory
        $this->assertSame([], $this->titles('notices', $nobody));
        $this->assertSame([], $this->titles('notices', $outsider));   // same department name, other factory
        $this->getJson("/api/v1/notices/$notice", $this->bearer($finishing))->assertNotFound();
        $this->getJson("/api/v1/notices/$notice", $this->bearer($production))->assertOk()->assertJsonPath('data.from_super_admin', true);
    }

    public function test_a_target_without_departments_is_every_worker_of_that_factory(): void
    {
        $demo = $this->makeFactory();
        $other = $this->makeFactory();
        $withDepartment = $this->makeUser(['department' => 'Anything'], $demo);
        $withoutDepartment = $this->makeUser(['department' => null], $demo);
        $outsider = $this->makeUser(['department' => 'Anything'], $other);

        $tip = $this->makeContent('tips', ['title' => 'Whole factory', 'factory_id' => -1, 'departments' => null, 'by_platform' => 1]);
        $this->target('tips', $tip, $demo->id, null);

        $this->assertSame(['Whole factory'], $this->titles('tips', $withDepartment));
        $this->assertSame(['Whole factory'], $this->titles('tips', $withoutDepartment));
        $this->assertSame([], $this->titles('tips', $outsider));
    }

    public function test_one_item_can_go_to_several_factories_with_different_departments(): void
    {
        $demo = $this->makeFactory();
        $other = $this->makeFactory();
        $a = $this->makeUser(['department' => 'Production'], $demo);
        $b = $this->makeUser(['department' => 'Sewing'], $other);
        $c = $this->makeUser(['department' => 'Production'], $other); // right name, but not chosen for that factory

        $training = $this->makeContent('trainings', ['title' => 'Group training', 'factory_id' => -1, 'departments' => null, 'by_platform' => 1]);
        $this->target('trainings', $training, $demo->id, 'Production');
        $this->target('trainings', $training, $other->id, 'Sewing');

        $this->assertSame(['Group training'], $this->titles('trainings', $a));
        $this->assertSame(['Group training'], $this->titles('trainings', $b));
        $this->assertSame([], $this->titles('trainings', $c));
    }

    public function test_targets_of_another_kind_of_content_do_not_leak(): void
    {
        $demo = $this->makeFactory();
        $user = $this->makeUser(['department' => 'Production'], $demo);
        $notice = $this->makeContent('notices', ['title' => 'Notice', 'factory_id' => -1, 'departments' => null]);
        $tip = $this->makeContent('tips', ['title' => 'Tip', 'factory_id' => -1, 'departments' => null]);
        $this->target('notices', $notice, $demo->id, null);

        $this->assertSame(['Notice'], $this->titles('notices', $user));
        $this->assertSame([], $this->titles('tips', $user)); // same id space, different type
        $this->assertGreaterThan(0, $tip);
    }

    public function test_quizzes_and_surveys_sent_to_chosen_factories_are_listed_and_flagged(): void
    {
        $demo = $this->makeFactory();
        $other = $this->makeFactory();
        $worker = $this->makeUser(['department' => 'Production'], $demo);
        $outsider = $this->makeUser(['department' => 'Production'], $other);

        $quiz = $this->makeSurvey(['title' => 'Group quiz', 'factory_id' => -1, 'departments' => null, 'by_platform' => 1], [['text' => 'Q?', 'options' => ['a', 'b'], 'answer' => 1]]);
        $this->target('surveys', $quiz, $demo->id, null);
        $mood = $this->makeHappiness(['title' => 'Group mood', 'factory_id' => -1, 'departments' => null, 'by_platform' => 1], [['text' => 'Q?']]);
        $this->target('happiness', $mood, $demo->id, 'Production');

        $surveys = collect($this->getJson('/api/v1/surveys', $this->bearer($worker))->assertOk()->json('data'));
        $this->assertSame(['Group quiz'], $surveys->pluck('title')->all());
        $this->assertTrue($surveys[0]['from_super_admin']);
        $this->assertSame(['Group mood'], $this->titles('happiness-surveys', $worker));
        $this->assertSame([], $this->titles('surveys', $outsider));
        $this->assertSame([], $this->titles('happiness-surveys', $outsider));
        $this->getJson("/api/v1/surveys/$quiz", $this->bearer($outsider))->assertNotFound();
    }

    public function test_a_new_audience_shows_on_the_next_request_even_with_the_cache_on(): void
    {
        config(['respect.cache.content_ttl' => 300]);
        $demo = $this->makeFactory();
        $other = $this->makeFactory();
        $user = $this->makeUser(['department' => 'Production'], $other);
        $notice = $this->makeContent('notices', ['title' => 'Moves', 'factory_id' => -1, 'departments' => null, 'updated_at' => '2026-12-01 10:00:00']);
        $this->target('notices', $notice, $demo->id, null);

        $this->assertSame([], $this->titles('notices', $user));

        // The dashboard adds the factory and touches the item.
        $this->target('notices', $notice, $other->id, null);
        DB::table('notices')->where('id', $notice)->update(['updated_at' => '2026-12-01 10:05:00']);

        $this->assertSame(['Moves'], $this->titles('notices', $user));
    }

    public function test_the_old_apps_lists_include_what_was_sent_to_the_factory(): void
    {
        $demo = $this->makeFactory();
        $other = $this->makeFactory();
        $user = $this->makeUser(['department' => 'Production'], $demo);
        $mine = $this->makeContent('notices', ['title' => 'Mine', 'factory_id' => $demo->id, 'departments' => 'Production']);
        $sent = $this->makeContent('notices', ['title' => 'Sent', 'factory_id' => -1, 'departments' => null]);
        $this->target('notices', $sent, $demo->id, null);
        $elsewhere = $this->makeContent('notices', ['title' => 'Elsewhere', 'factory_id' => -1, 'departments' => null]);
        $this->target('notices', $elsewhere, $other->id, null);

        $titles = collect($this->getJson('/api/notice/'.$demo->id, $this->bearer($user))->json())->pluck('title')->all();

        $this->assertEqualsCanonicalizing(['Mine', 'Sent'], $titles);
        $this->assertGreaterThan(0, $mine);
    }

    public function test_a_grievance_the_super_admin_opened_is_flagged(): void
    {
        $demo = $this->makeFactory();
        $user = $this->makeUser([], $demo);
        $sent = $this->ticketFor($user, ['by_platform' => 1, 'details' => 'From head office']);
        $own = $this->ticketFor($user);

        $rows = collect($this->getJson('/api/v1/tickets', $this->bearer($user))->assertOk()->json('data'))->keyBy('id');

        $this->assertTrue($rows[$sent->id]['from_super_admin']);
        $this->assertFalse($rows[$own->id]['from_super_admin']);
    }
}
