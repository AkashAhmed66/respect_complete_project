<?php

namespace Tests\Feature;

use App\Exports\TrainingExport;
use App\Models\Notice;
use App\Services\Content\Audience;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

/** A super admin posts to chosen factories (and some of their departments), or to everyone. */
class SuperAdminAudienceTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    private array $workers = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();

        foreach (['Production', 'Finishing'] as $name) {
            $this->insertRow('departments', ['name' => $name, 'factoryId' => $this->factory->id]);
        }
        foreach (['Sewing', 'Cutting'] as $name) {
            $this->insertRow('departments', ['name' => $name, 'factoryId' => $this->otherFactory->id]);
        }
        $this->workers = [
            'prod' => $this->employee, // Demo Garments, Production
            'fin' => $this->makeUser(3, ['factory_id' => $this->factory->id, 'department' => 'Finishing']),
            'sew' => $this->makeUser(3, ['factory_id' => $this->otherFactory->id, 'department' => 'Sewing']),
            'cut' => $this->makeUser(3, ['factory_id' => $this->otherFactory->id, 'department' => 'Cutting']),
        ];
    }

    private function notice(array $audience, array $extra = []): array
    {
        return $extra + ['id' => -1, 'title' => 'From the head office', 'description' => 'Read this', 'author' => 'Super Admin', 'audience' => json_encode($audience)];
    }

    private function badge(string $worker): int
    {
        return (int) DB::table('notification_counts')->where('user_id', $this->workers[$worker]->id)->value('notice_count');
    }

    public function test_posting_to_everyone_is_factory_zero_posted_by_the_super_admin_and_raises_every_workers_badge(): void
    {
        $this->push->shouldReceive('pushNotification')->once();

        $this->actingAs($this->superAdmin)->postJson('/notice-list', $this->notice(['mode' => 'all']))->assertOk()->assertExactJson(['Created']);

        $row = DB::table('notices')->first();
        $this->assertSame(0, (int) $row->factory_id);
        $this->assertSame(1, (int) $row->by_platform);
        $this->assertSame($this->superAdmin->id, (int) $row->posted_by);
        foreach (array_keys($this->workers) as $worker) {
            $this->assertSame(1, $this->badge($worker), $worker);
        }
    }

    public function test_posting_to_chosen_factories_and_departments_reaches_only_them(): void
    {
        $this->push->shouldReceive('pushNotification')->once()->withArgs(function ($screen, $item) {
            return $screen === 'ViewNoticeScreen' && $item->isTargeted() && count($item->audience()) === 2;
        });

        $this->actingAs($this->superAdmin)->postJson('/notice-list', $this->notice([
            'mode' => 'targets',
            'targets' => [
                ['factory_id' => $this->factory->id, 'departments' => ['Production']],
                ['factory_id' => $this->otherFactory->id, 'departments' => []], // every department of that factory
            ],
        ]))->assertOk();

        $notice = Notice::query()->with('targets')->first();
        $this->assertSame(-1, (int) $notice->factory_id);
        $this->assertTrue((bool) $notice->by_platform);
        $this->assertCount(2, $notice->targets);
        $this->assertSame('Production', $notice->targets->firstWhere('factory_id', $this->factory->id)->departments);
        $this->assertNull($notice->targets->firstWhere('factory_id', $this->otherFactory->id)->departments);

        $this->assertSame(1, $this->badge('prod'));
        $this->assertSame(0, $this->badge('fin'));   // not a chosen department
        $this->assertSame(1, $this->badge('sew'));   // whole other factory
        $this->assertSame(1, $this->badge('cut'));
    }

    public function test_the_audience_must_be_valid(): void
    {
        $post = fn ($audience) => $this->actingAs($this->superAdmin)->postJson('/notice-list', $this->notice($audience));

        $post(['mode' => 'targets', 'targets' => []])->assertJsonValidationErrors('audience');
        $post(['mode' => 'nobody'])->assertJsonValidationErrors('audience');
        $post(['mode' => 'targets', 'targets' => [['factory_id' => 999999, 'departments' => []]]])->assertJsonValidationErrors('audience');
        $post(['mode' => 'targets', 'targets' => [['factory_id' => $this->factory->id, 'departments' => ['Sewing']]]])->assertJsonValidationErrors('audience'); // other factory's department
        $post(['mode' => 'targets', 'targets' => [['factory_id' => $this->factory->id, 'departments' => []], ['factory_id' => $this->factory->id, 'departments' => []]]])->assertJsonValidationErrors('audience');
        $this->actingAs($this->superAdmin)->postJson('/notice-list', $this->notice([]) + ['audience' => ''])->assertJsonValidationErrors('audience');
        $this->assertSame(0, DB::table('notices')->count());
    }

    public function test_the_publish_time_is_early_enough_for_every_target_factory(): void
    {
        $this->otherFactory->forceFill(['time_zone' => 'America/New_York'])->save();
        $this->factory->forceFill(['time_zone' => 'Asia/Dhaka'])->save();

        $time = Audience::publishTime([['factory_id' => $this->factory->id], ['factory_id' => $this->otherFactory->id]], 'UTC');

        // New York is the furthest behind: the stamp is its local time, which every other zone has already reached.
        $this->assertSame(now('America/New_York')->format('Y-m-d H:i'), substr($time, 0, 16));
    }

    public function test_factory_admins_see_what_was_sent_to_their_factory_and_cannot_change_it(): void
    {
        $this->push->shouldIgnoreMissing();
        $this->actingAs($this->superAdmin)->postJson('/notice-list', $this->notice(['mode' => 'targets', 'targets' => [['factory_id' => $this->factory->id, 'departments' => []]]], ['title' => 'For Demo']))->assertOk();
        $this->actingAs($this->superAdmin)->postJson('/notice-list', $this->notice(['mode' => 'targets', 'targets' => [['factory_id' => $this->otherFactory->id, 'departments' => []]]], ['title' => 'For Other']))->assertOk();
        $this->actingAs($this->superAdmin)->postJson('/notice-list', $this->notice(['mode' => 'all'], ['title' => 'For all']))->assertOk();
        $id = DB::table('notices')->where('title', 'For Demo')->value('id');

        $rows = collect($this->actingAs($this->factoryAdmin)->getJson('/notice-list?'.http_build_query($this->dataTable()))->assertOk()->json('data'))->keyBy('title');
        $this->assertEqualsCanonicalizing(['For Demo', 'For all'], $rows->keys()->all());
        $this->assertTrue($rows['For Demo']['locked']);
        $this->assertTrue($rows['For Demo']['by_platform']);
        $this->assertStringContainsString('Demo Garments Ltd', $rows['For Demo']['audience_text']);

        $this->actingAs($this->factoryAdmin)->postJson('/notice-list', $this->notice(['mode' => 'all'], ['id' => $id, 'departments' => 'Production']))->assertForbidden();
        $this->actingAs($this->factoryAdmin)->deleteJson("/notice-list/{$id}")->assertForbidden();
        $this->actingAs($this->factoryAdmin)->postJson('/notice-list/bulk-delete', ['ids' => [$id]])->assertOk()->assertJson(['deleted' => 0, 'skipped' => 1]);
        $other = DB::table('notices')->where('title', 'For Other')->value('id');
        $this->actingAs($this->factoryAdmin)->getJson("/notice-list/{$other}/edit")->assertNotFound();
        $this->assertDatabaseHas('notices', ['id' => $id]);

        // The super admin can.
        $this->actingAs($this->superAdmin)->deleteJson("/notice-list/{$id}")->assertNoContent();
        $this->assertSame(0, DB::table('content_targets')->where('content_id', $id)->where('content_type', 'notices')->count());
    }

    public function test_the_super_admin_edits_the_audience_and_the_editor_gets_it_back(): void
    {
        $this->push->shouldIgnoreMissing();
        $this->actingAs($this->superAdmin)->postJson('/notice-list', $this->notice(['mode' => 'targets', 'targets' => [['factory_id' => $this->factory->id, 'departments' => ['Production']]]]))->assertOk();
        $id = DB::table('notices')->value('id');

        $this->actingAs($this->superAdmin)->getJson("/notice-list/{$id}/edit")->assertOk()
            ->assertJsonPath('audience.mode', 'targets')
            ->assertJsonPath('audience.targets.0.factory_id', $this->factory->id)
            ->assertJsonPath('audience.targets.0.departments', ['Production']);

        $this->actingAs($this->superAdmin)->postJson('/notice-list', $this->notice(['mode' => 'targets', 'targets' => [['factory_id' => $this->otherFactory->id, 'departments' => ['Sewing', 'Cutting']]]], ['id' => $id]))
            ->assertOk()->assertExactJson(['Updated']);

        $this->assertSame(1, DB::table('content_targets')->where('content_id', $id)->count());
        $this->assertSame($this->otherFactory->id, (int) DB::table('content_targets')->where('content_id', $id)->value('factory_id'));
        $this->assertSame(1, DB::table('notices')->where('id', $id)->value('by_platform'));

        // Switching to everyone removes the targets and makes it factory 0.
        $this->actingAs($this->superAdmin)->postJson('/notice-list', $this->notice(['mode' => 'all'], ['id' => $id]))->assertOk();
        $this->assertSame(0, (int) DB::table('notices')->where('id', $id)->value('factory_id'));
        $this->assertSame(0, DB::table('content_targets')->where('content_id', $id)->count());
    }

    public function test_deleting_withdraws_the_badges_of_every_targeted_factory(): void
    {
        $this->push->shouldIgnoreMissing();
        $this->actingAs($this->superAdmin)->postJson('/notice-list', $this->notice(['mode' => 'targets', 'targets' => [
            ['factory_id' => $this->factory->id, 'departments' => ['Production']],
            ['factory_id' => $this->otherFactory->id, 'departments' => []],
        ]]))->assertOk();
        $id = DB::table('notices')->value('id');
        $this->assertSame(1, $this->badge('sew'));

        $this->actingAs($this->superAdmin)->deleteJson("/notice-list/{$id}")->assertNoContent();

        foreach (['prod', 'sew', 'cut'] as $worker) {
            $this->assertSame(0, $this->badge($worker), $worker);
        }
    }

    public function test_a_super_admins_quiz_is_a_draft_until_published_and_its_questions_are_locked_for_factory_admins(): void
    {
        $this->push->shouldIgnoreMissing();
        $this->actingAs($this->superAdmin)->postJson('/survey-list', ['id' => -1, 'title' => 'Group quiz', 'author' => 'Super Admin', 'endDate' => now()->addWeek()->format('Y-m-d H:i'),
            'audience' => json_encode(['mode' => 'targets', 'targets' => [['factory_id' => $this->factory->id, 'departments' => []]]])])->assertOk();
        $quiz = DB::table('surveys')->first();
        $this->assertSame(-1, (int) $quiz->factory_id);
        $this->assertSame(1, (int) $quiz->draft);
        $this->assertSame(0, (int) DB::table('notification_counts')->where('user_id', $this->workers['prod']->id)->value('quiz_count'));

        $this->actingAs($this->superAdmin)->postJson('/question-list', [
            'id' => -1, 'question' => 'Q?', 'survey_id' => $quiz->id, 'option1' => 'a', 'option2' => 'b', 'answer' => 1,
        ])->assertOk();

        $this->actingAs($this->factoryAdmin)->postJson('/question-list', ['id' => -1, 'question' => 'Mine', 'survey_id' => $quiz->id, 'option1' => 'a', 'option2' => 'b', 'answer' => 1])->assertForbidden();
        $this->actingAs($this->factoryAdmin)->getJson("/question-list/{$quiz->id}")->assertOk(); // can read
        $this->actingAs($this->factoryAdmin)->postJson("/survey-list/{$quiz->id}/publish")->assertForbidden();

        $this->actingAs($this->superAdmin)->postJson("/survey-list/{$quiz->id}/publish")->assertOk();
        $this->assertSame(1, (int) DB::table('notification_counts')->where('user_id', $this->workers['prod']->id)->value('quiz_count'));
        $this->assertSame(1, (int) DB::table('notification_counts')->where('user_id', $this->workers['fin']->id)->value('quiz_count'));
        $this->assertSame(0, (int) DB::table('notification_counts')->where('user_id', $this->workers['sew']->id)->value('quiz_count'));
    }

    public function test_a_super_admin_inside_a_factory_still_posts_to_that_factory_but_as_super_admin(): void
    {
        $this->push->shouldIgnoreMissing();
        $admin = $this->inFactory($this->superAdmin, $this->factory);

        $this->actingAs($admin)->postJson('/notice-list', ['id' => -1, 'title' => 'Inside', 'description' => 'x', 'author' => 'Super Admin', 'departments' => 'Production'])->assertOk();

        $row = DB::table('notices')->first();
        $this->assertSame($this->factory->id, (int) $row->factory_id);
        $this->assertSame(1, (int) $row->by_platform);
        $this->assertSame(1, $this->badge('prod'));
        $this->assertSame(0, $this->badge('fin'));
    }

    public function test_the_department_filter_finds_items_sent_to_that_department(): void
    {
        $this->push->shouldIgnoreMissing();
        $this->actingAs($this->superAdmin)->postJson('/notice-list', $this->notice(['mode' => 'targets', 'targets' => [['factory_id' => $this->otherFactory->id, 'departments' => ['Sewing']]]], ['title' => 'Sewing only']))->assertOk();
        $this->actingAs($this->superAdmin)->postJson('/notice-list', $this->notice(['mode' => 'targets', 'targets' => [['factory_id' => $this->factory->id, 'departments' => []]]], ['title' => 'Demo all']))->assertOk();

        $this->actingAs($this->superAdmin)->getJson('/notice-list?'.http_build_query($this->dataTable(['department' => 'Sewing'])))
            ->assertOk()->assertJsonPath('recordsTotal', 1)->assertJsonPath('data.0.title', 'Sewing only');
    }

    public function test_attendees_of_an_item_sent_to_several_factories_are_all_the_people_it_reached(): void
    {
        $audience = [
            ['factory_id' => $this->factory->id, 'departments' => 'Production', 'all' => false],
            ['factory_id' => $this->otherFactory->id, 'departments' => null, 'all' => true],
        ];

        // Demo Garments' Production worker plus both of the other factory's workers.
        $this->assertSame(3, TrainingExport::countFor(0, $audience));
        $this->assertSame(2, TrainingExport::countFor($this->otherFactory->id));
    }
}
