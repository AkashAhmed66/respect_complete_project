<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ContentFeedTest extends ContentTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['respect.cache.content_ttl' => 0]);
    }

    public function test_all_content_endpoints_require_authentication(): void
    {
        foreach (['notices', 'notices/1', 'tips', 'trainings/1', 'surveys', 'surveys/1', 'happiness-surveys', 'happiness-surveys/1'] as $path) {
            $this->getJson("/api/v1/$path")->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');
        }
        $this->postJson('/api/v1/notices/1/seen')->assertUnauthorized();
        $this->postJson('/api/v1/surveys/1/attempts', [])->assertUnauthorized();
        $this->postJson('/api/v1/happiness-surveys/1/responses', [])->assertUnauthorized();
    }

    public function test_notice_list_has_the_documented_shape(): void
    {
        $factory = $this->makeFactory(['time_zone' => 'Asia/Dhaka']);
        $user = $this->makeUser([], $factory);
        $id = $this->makeContent('notices', [
            'title' => 'Holiday', 'date' => '2026-09-24 17:31:44', 'factory_id' => $factory->id,
            'departments' => 'HR,  Production', 'imageUrl' => 'notice.jpg',
        ]);

        $this->getJson('/api/v1/notices', $this->bearer($user))
            ->assertOk()
            ->assertExactJson(['data' => [[
                'id' => $id, 'title' => 'Holiday', 'description' => 'Body', 'description_html' => null,
                'published_at' => '2026-09-24T17:31:44+06:00',
                'image_url' => url('/images').'/notice.jpg', 'author' => 'HR', 'from_super_admin' => false,
                'departments' => ['HR', 'Production'], 'factory_id' => $factory->id, 'seen' => false,
            ]], 'meta' => ['per_page' => 20, 'has_more' => false, 'next_cursor' => null]]);
    }

    public function test_empty_list(): void
    {
        $this->getJson('/api/v1/notices', $this->bearer($this->makeUser()))
            ->assertOk()->assertExactJson(['data' => [], 'meta' => ['per_page' => 20, 'has_more' => false, 'next_cursor' => null]]);
    }

    public function test_visibility_rules(): void
    {
        $factory = $this->makeFactory();
        $other = $this->makeFactory();
        $user = $this->makeUser(['department' => 'Production'], $factory);

        $all = $this->makeContent('notices', ['title' => 'all']);
        $mine = $this->makeContent('notices', ['title' => 'mine', 'factory_id' => $factory->id, 'departments' => 'HR, Production']);
        $wrongDept = $this->makeContent('notices', ['factory_id' => $factory->id, 'departments' => 'HR']);
        $wrongFactory = $this->makeContent('notices', ['factory_id' => $other->id, 'departments' => 'Production']);
        $future = $this->makeContent('notices', ['date' => now()->addDay()->toDateTimeString()]);

        $ids = collect($this->getJson('/api/v1/notices', $this->bearer($user))->assertOk()->json('data'))->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$all, $mine], $ids);

        $headers = $this->bearer($user);
        $this->getJson("/api/v1/notices/$mine", $headers)->assertOk()->assertJsonPath('data.id', $mine);
        foreach ([$wrongDept, $wrongFactory, $future, 99999] as $hidden) {
            $this->getJson("/api/v1/notices/$hidden", $headers)->assertNotFound()->assertJsonPath('code', 'not_found');
            $this->postJson("/api/v1/notices/$hidden/seen", [], $headers)->assertNotFound();
        }
        $this->getJson('/api/v1/notices/abc', $headers)->assertNotFound();
    }

    public function test_publish_date_is_compared_in_the_factory_timezone(): void
    {
        // 02:00 UTC "now": Dhaka (+6) is 08:00, Honolulu (-10) is 16:00 the previous day.
        $this->travelTo(now()->setTime(2, 0));
        $dhaka = $this->makeUser([], $this->makeFactory(['time_zone' => 'Asia/Dhaka']));
        $honolulu = $this->makeUser([], $this->makeFactory(['time_zone' => 'Pacific/Honolulu']));
        $this->makeContent('notices', ['date' => now()->setTime(5, 0)->toDateTimeString()]);

        $this->assertCount(1, $this->getJson('/api/v1/notices', $this->bearer($dhaka))->json('data'));
        $this->assertCount(0, $this->getJson('/api/v1/notices', $this->bearer($honolulu))->json('data'));
    }

    public function test_user_without_a_factory_uses_utc_and_sees_only_global_content(): void
    {
        $user = $this->makeUser(['factory_id' => null]);
        $this->makeContent('notices', ['title' => 'global']);
        $this->makeContent('notices', ['factory_id' => 5, 'departments' => 'Production']);

        $this->getJson('/api/v1/notices', $this->bearer($user))->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.published_at', '2020-01-01T00:00:00+00:00');
    }

    public function test_cursor_pagination_newest_first_with_tie_break_on_id(): void
    {
        $user = $this->makeUser();
        $ids = [];
        foreach (['2021-01-01', '2021-01-01', '2022-01-01', '2020-01-01', '2021-06-01'] as $date) {
            $ids[] = $this->makeContent('notices', ['date' => "$date 10:00:00"]);
        }
        $expected = [$ids[2], $ids[4], $ids[1], $ids[0], $ids[3]];

        $headers = $this->bearer($user);
        $seen = [];
        $cursor = null;
        do {
            $res = $this->getJson('/api/v1/notices?per_page=2'.($cursor ? '&cursor='.urlencode($cursor) : ''), $headers)->assertOk();
            $seen = array_merge($seen, $res->json('data.*.id'));
            $cursor = $res->json('meta.next_cursor');
        } while ($res->json('meta.has_more'));

        $this->assertSame($expected, $seen);
        $this->assertNull($cursor);
    }

    public function test_per_page_is_clamped_and_a_garbage_cursor_is_ignored(): void
    {
        $user = $this->makeUser();
        $this->makeContent('notices');

        $this->getJson('/api/v1/notices?per_page=500', $this->bearer($user))->assertOk()->assertJsonPath('meta.per_page', 50);
        $this->getJson('/api/v1/notices?cursor=garbage', $this->bearer($user))->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/notices?per_page=abc', $this->bearer($user))->assertStatus(422)->assertJsonValidationErrors('per_page');
    }

    public function test_seen_is_per_user_idempotent_and_overlaid_on_lists_and_detail(): void
    {
        $factory = $this->makeFactory();
        $a = $this->makeUser([], $factory);
        $b = $this->makeUser([], $factory);
        $id = $this->makeContent('notices');
        $other = $this->makeContent('notices');

        $this->postJson("/api/v1/notices/$id/seen", [], $this->bearer($a))->assertNoContent();
        $this->postJson("/api/v1/notices/$id/seen", [], $this->bearer($a))->assertNoContent();

        $this->assertSame(1, DB::table('notification_queues')->where(['type' => 'notice', 'not_id' => $id, 'user_id' => $a->id])->count());
        $flags = fn ($user) => collect($this->getJson('/api/v1/notices', $this->bearer($user))->json('data'))->pluck('seen', 'id')->all();
        $this->assertEquals([$id => true, $other => false], $flags($a));
        $this->assertEquals([$id => false, $other => false], $flags($b));
        $this->getJson("/api/v1/notices/$id", $this->bearer($a))->assertJsonPath('data.seen', true);
    }

    public function test_seen_markers_are_separate_per_kind(): void
    {
        $user = $this->makeUser();
        $tip = $this->makeContent('tips');
        $training = $this->makeContent('trainings');
        $headers = $this->bearer($user);

        $this->postJson("/api/v1/tips/$tip/seen", [], $headers)->assertNoContent();
        $this->postJson("/api/v1/trainings/$training/seen", [], $headers)->assertNoContent();

        $this->assertDatabaseHas('notification_queues', ['type' => 'tips', 'not_id' => $tip, 'user_id' => $user->id]);
        $this->assertDatabaseHas('notification_queues', ['type' => 'training', 'not_id' => $training, 'user_id' => $user->id]);
        $this->assertTrue($this->getJson('/api/v1/tips', $headers)->json('data.0.seen'));
        $this->assertTrue($this->getJson('/api/v1/trainings', $headers)->json('data.0.seen'));
    }

    public function test_tips_expose_category_link_and_filter_by_category(): void
    {
        $user = $this->makeUser();
        DB::table('tipscategories')->insert(['id' => 1, 'category' => 'Financial Literacy', 'logoUrl' => 'x.png']);
        DB::table('tipscategories')->insert(['id' => 2, 'category' => 'Health', 'logoUrl' => 'y.png']);
        $a = $this->makeContent('tips', ['categoryId' => 1, 'link' => 'https://example.test/a']);
        $b = $this->makeContent('tips', ['categoryId' => 2]);
        $c = $this->makeContent('tips', ['categoryId' => null]);
        $headers = $this->bearer($user);

        $all = collect($this->getJson('/api/v1/tips', $headers)->assertOk()->json('data'))->keyBy('id');
        $this->assertSame(['id' => 1, 'name' => 'Financial Literacy'], $all[$a]['category']);
        $this->assertSame('https://example.test/a', $all[$a]['link']);
        $this->assertNull($all[$b]['link']);
        $this->assertNull($all[$c]['category']);
        $this->assertNull($all[$a]['survey_id']);

        $this->getJson('/api/v1/tips?category_id=2', $headers)->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $b);
        $this->getJson('/api/v1/tips?category_id=x', $headers)->assertStatus(422);
        $this->getJson("/api/v1/tips/$a", $headers)->assertJsonPath('data.category.name', 'Financial Literacy');
    }

    public function test_trainings_expose_link(): void
    {
        $user = $this->makeUser();
        $id = $this->makeContent('trainings', ['link' => 'https://video.test/1']);

        $this->getJson("/api/v1/trainings/$id", $this->bearer($user))
            ->assertOk()->assertJsonPath('data.link', 'https://video.test/1')->assertJsonPath('data.survey_id', null);
    }

    public function test_page_cache_is_per_audience_and_never_caches_user_flags(): void
    {
        config(['respect.cache.content_ttl' => 60]);
        Cache::flush();
        $factory = $this->makeFactory();
        $a = $this->makeUser([], $factory);
        $b = $this->makeUser([], $factory);
        $id = $this->makeContent('notices', ['title' => 'first']);

        $this->getJson('/api/v1/notices', $this->bearer($a))->assertJsonPath('data.0.title', 'first');
        $this->postJson("/api/v1/notices/$id/seen", [], $this->bearer($a))->assertNoContent();
        DB::table('notices')->where('id', $id)->update(['title' => 'changed']);

        // Cached public part is served (stale title) ...
        $res = $this->getJson('/api/v1/notices', $this->bearer($a))->assertJsonPath('data.0.title', 'first');
        // ... but the flag is live and per user.
        $this->assertTrue($res->json('data.0.seen'));
        $this->assertFalse($this->getJson('/api/v1/notices', $this->bearer($b))->json('data.0.seen'));
    }

    public function test_content_published_edited_or_deleted_in_the_dashboard_shows_on_the_next_request_despite_the_cache(): void
    {
        config(['respect.cache.content_ttl' => 600]);
        Cache::flush();
        $user = $this->makeUser();
        $first = $this->makeContent('notices', ['title' => 'first']);

        $this->getJson('/api/v1/notices', $this->bearer($user))->assertJsonCount(1, 'data');

        // Published: the pushed notice is there at once, not after the cache expires.
        $second = $this->makeContent('notices', ['title' => 'second']);
        $this->getJson('/api/v1/notices', $this->bearer($user))->assertJsonCount(2, 'data');

        // Edited (the dashboard saves through Eloquent, which moves updated_at).
        DB::table('notices')->where('id', $second)->update(['title' => 'second, edited', 'updated_at' => now()->addMinute()]);
        $titles = collect($this->getJson('/api/v1/notices', $this->bearer($user))->json('data'))->pluck('title')->all();
        $this->assertContains('second, edited', $titles);

        // Deleted.
        DB::table('notices')->where('id', $first)->delete();
        $this->getJson('/api/v1/notices', $this->bearer($user))->assertJsonCount(1, 'data');

        // Another factory's content does not invalidate this audience's page (and is not shown).
        $other = $this->makeFactory();
        $this->makeContent('notices', ['title' => 'elsewhere', 'factory_id' => $other->id]);
        $this->getJson('/api/v1/notices', $this->bearer($user))->assertJsonCount(1, 'data');
    }

    public function test_a_failing_cache_does_not_fail_the_request(): void
    {
        config(['respect.cache.content_ttl' => 60]);
        Cache::shouldReceive('get')->andThrow(new \RuntimeException('down'));
        Cache::shouldReceive('put')->andThrow(new \RuntimeException('down'));
        $this->makeContent('notices');

        $this->getJson('/api/v1/notices', $this->bearer($this->makeUser()))->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_list_query_count_does_not_grow_with_rows(): void
    {
        $user = $this->makeUser();
        DB::table('tipscategories')->insert(['id' => 1, 'category' => 'C', 'logoUrl' => 'x']);
        $headers = $this->bearer($user);

        $count = function (string $path) use ($headers) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson($path, $headers)->assertOk();
            $n = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $n;
        };

        foreach (['notices' => 'notices', 'tips' => 'tips', 'trainings' => 'trainings'] as $path => $table) {
            for ($i = 0; $i < 3; $i++) {
                $this->makeContent($table, $table === 'tips' ? ['categoryId' => 1] : []);
            }
            $this->getJson("/api/v1/$path", $headers); // warm any one-off queries
            $few = $count("/api/v1/$path");
            for ($i = 0; $i < 27; $i++) {
                $this->makeContent($table, $table === 'tips' ? ['categoryId' => 1] : []);
            }
            $this->assertSame($few, $count("/api/v1/$path"), "$path list query count must be constant");
        }
    }
}
