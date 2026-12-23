<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

class DashboardStatsTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    private function ticket(int $factoryId, string $status = 'open', string $topic = 'Safety', ?string $number = null): int
    {
        return $this->insertRow('tickets', [
            'topic' => $topic, 'title' => 'Blocked exit', 'details' => 'The exit is blocked', 'factory_id' => $factoryId,
            'status' => $status, 'user_id' => $this->employee->id, 'anonymus' => 0,
            'ticket_number' => $number ?? 'T'.mt_rand(1000, 99999999), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_a_factory_admin_only_sees_their_own_factorys_figures(): void
    {
        $this->ticket($this->factory->id, 'open', 'Safety');
        $this->ticket($this->factory->id, 'closed', 'Wages');
        $this->ticket($this->otherFactory->id, 'open', 'Harassment');

        $stats = $this->actingAs($this->factoryAdmin)->getJson('/get-graph-data')->assertOk()->json();

        $this->assertFalse($stats['platform']);
        $this->assertSame(2, $stats['ticket_count']);
        $this->assertSame(1, $stats['resolved_ticket']);
        $this->assertSame(1, $stats['open_ticket']);
        $this->assertEqualsCanonicalizing(['Safety', 'Wages'], array_keys($stats['topics']));
        $this->assertSame([], $stats['factories']);
        $this->assertSame(1, $stats['user_count']);
        $this->assertSame(array_sum($stats['trend']['opened']), 2);

        $page = $this->actingAs($this->factoryAdmin)->get('/dashboard/analytics')->assertOk();
        $page->assertSee('Open grievances')->assertDontSee('Other Textiles Ltd')->assertDontSee('Harassment');
    }

    public function test_the_platform_view_adds_up_every_factory_and_compares_them(): void
    {
        $this->ticket($this->factory->id);
        $this->ticket($this->otherFactory->id, 'closed');

        $stats = $this->actingAs($this->superAdmin)->getJson('/get-graph-data')->assertOk()->json();

        $this->assertTrue($stats['platform']);
        $this->assertSame(2, $stats['ticket_count']);
        $this->assertSame(1, $stats['resolved_ticket']);
        $this->assertEqualsCanonicalizing(['Demo Garments Ltd', 'Other Textiles Ltd'], array_column($stats['factories'], 'name'));
        $this->assertSame(2, $stats['factory_count']);

        $this->actingAs($this->superAdmin)->get('/dashboard/analytics')
            ->assertOk()
            ->assertSee('Factories at a glance')
            ->assertSee('Resolution rate');
    }

    public function test_the_trend_counts_opened_and_resolved_by_month(): void
    {
        $this->ticket($this->factory->id, 'closed');

        $trend = $this->actingAs($this->factoryAdmin)->getJson('/get-graph-data')->json('trend');

        $this->assertCount(6, $trend['labels']);
        $this->assertSame(now()->format('M'), $trend['labels'][5]);
        $this->assertSame(1, $trend['opened'][5]);
        $this->assertSame(1, $trend['resolved'][5]);
    }

    public function test_a_topic_cannot_break_out_of_the_embedded_chart_data(): void
    {
        $this->ticket($this->factory->id, 'open', '</script><script>alert(1)</script>');

        $this->actingAs($this->factoryAdmin)->get('/dashboard/analytics')
            ->assertOk()
            ->assertDontSee('</script><script>alert(1)', false);
    }

    public function test_figures_are_withheld_when_ticket_access_is_off(): void
    {
        $this->ticket($this->factory->id);
        \Illuminate\Support\Facades\DB::table('factorys')->where('id', $this->factory->id)->update(['ticketAccess' => '0']);

        $stats = $this->actingAs($this->factoryAdmin)->getJson('/get-graph-data')->assertOk()->json();

        $this->assertSame(0, $stats['ticket_count']);
        $this->assertSame(0, $stats['open_ticket']);
        $this->assertSame([], $stats['topics']);
        $this->assertSame(0, array_sum($stats['trend']['opened']));
        $this->actingAs($this->factoryAdmin)->get('/dashboard/analytics')->assertOk()->assertDontSee('chart-trend')->assertDontSee('Open grievances');
    }

    public function test_the_engagement_cards_follow_the_counters_and_there_are_no_duplicate_charts(): void
    {
        $html = $this->actingAs($this->factoryAdmin)->get('/dashboard/analytics')->assertOk()->getContent();

        // One card per kind, straight after the counters and before the trend.
        $order = array_map(fn ($id) => strpos($html, 'id="'.$id.'"'), ['chart-notice', 'chart-tips', 'chart-quiz', 'chart-grievances', 'chart-training', 'chart-survey', 'chart-trend']);
        $this->assertNotContains(false, $order);
        $sorted = $order;
        sort($sorted);
        $this->assertSame($sorted, $order);
        $this->assertGreaterThan(strpos($html, 'Resolution rate') ?: strpos($html, 'Open grievances'), $order[0]);

        // The charts that repeated these (and the removed ones) are gone.
        foreach (['Gender Equality', 'Grievance status', 'chart-status', 'chart-engagement', 'Latest content and participation'] as $gone) {
            $this->assertStringNotContainsString($gone, $html);
        }
    }

    private function notice(int $factoryId, string $title, int $minutesAgo = 0): int
    {
        return $this->insertRow('notices', [
            'title' => $title, 'description' => 'Body', 'author' => 'HR', 'departments' => 'Production', 'date' => now(),
            'imageUrl' => 'notice.jpg', 'factory_id' => $factoryId, 'created_at' => now()->subMinutes($minutesAgo),
        ]);
    }

    private function read(int $userId, int $noticeId): void
    {
        $this->insertRow('notification_queues', ['type' => 'notice', 'not_id' => $noticeId, 'user_id' => $userId, 'created_at' => now()]);
    }

    public function test_the_platform_view_adds_up_each_factorys_latest_notice(): void
    {
        $other = $this->makeUser(3, ['factory_id' => $this->otherFactory->id, 'department' => 'Production']);
        $this->makeUser(3, ['factory_id' => $this->otherFactory->id, 'department' => 'Production']);
        $this->notice($this->factory->id, 'Older notice', 60);
        $demo = $this->notice($this->factory->id, 'Holiday notice');
        $textiles = $this->notice($this->otherFactory->id, 'Canteen notice');
        $this->read($this->employee->id, $demo);
        $this->read($other->id, $textiles);

        $stats = $this->actingAs($this->superAdmin)->getJson('/get-graph-data')->assertOk()->json();

        // Nothing was posted for everyone, yet the card is filled: 2 of the 3 workers read their factory's latest notice.
        $this->assertSame('The latest notice in 2 of 2 factories', $stats['latest']['notice']);
        $this->assertSame(2, $stats['notice_seen']);
        $this->assertSame(3, $stats['reach_base']['notice']);
        $this->assertNull($stats['latest']['quiz']);

        $rows = collect($stats['factory_table'])->keyBy('name');
        $this->assertSame(100, $rows['Demo Garments Ltd']['notice']);
        $this->assertSame(50, $rows['Other Textiles Ltd']['notice']);
        $this->assertNull($rows['Other Textiles Ltd']['quiz']);
        $this->assertSame(2, $rows['Demo Garments Ltd']['content']);

        $this->actingAs($this->superAdmin)->get('/dashboard/analytics')
            ->assertOk()
            ->assertSee('Factory comparison')
            ->assertSee('Other Textiles Ltd')
            ->assertSee('Nothing published');
    }

    public function test_a_factory_only_counts_its_own_workers_as_readers(): void
    {
        $everyone = $this->notice(0, 'For everyone');
        $stranger = $this->makeUser(3, ['factory_id' => $this->otherFactory->id]);
        $this->read($this->employee->id, $everyone);
        $this->read($stranger->id, $everyone);

        $stats = $this->actingAs($this->factoryAdmin)->getJson('/get-graph-data')->assertOk()->json();

        $this->assertSame('For everyone', $stats['latest']['notice']);
        $this->assertSame(1, $stats['notice_seen']);
        $this->assertSame([], $stats['factory_table']);
        $this->actingAs($this->factoryAdmin)->get('/dashboard/analytics')->assertOk()->assertDontSee('Factory comparison');
    }

    public function test_a_worker_who_answered_every_quiz_question_counts_once(): void
    {
        $quiz = $this->insertRow('surveys', [
            'title' => 'Fire quiz', 'author' => 'HR', 'departments' => 'Production', 'date' => now(), 'imageUrl' => 'survey.jpg',
            'factory_id' => $this->factory->id, 'draft' => 0, 'endDate' => now()->addWeek(),
        ]);
        foreach ([1, 2, 3] as $question) {
            $this->insertRow('survey_responses', [
                'user_id' => $this->employee->id, 'factory_id' => $this->factory->id, 'survey_id' => $quiz, 'question_id' => $question, 'answer' => 1,
            ]);
        }

        $stats = $this->actingAs($this->factoryAdmin)->getJson('/get-graph-data')->assertOk()->json();

        $this->assertSame('Fire quiz', $stats['latest']['quiz']);
        $this->assertSame(1, $stats['survey_seen']);
    }
}
