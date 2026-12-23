<?php

namespace Tests\Feature;

use App\Services\FirebaseService;
use App\Services\Push\PushTopics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\MessageTarget;
use Kreait\Firebase\Messaging\MulticastSendReport;
use Kreait\Firebase\Messaging\SendReport;
use Mockery;
use RuntimeException;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

/**
 * Phones subscribed to Firebase topics are notified with one call per topic; everyone else with the per-device push.
 * Firebase is a fake that records what it was asked.
 */
class PushTopicsTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    /** @var list<array{0: string, 1: list<string>}> */
    private array $subscribed = [];

    /** @var list<array{0: string, 1: list<string>}> */
    private array $unsubscribed = [];

    /** every call in order: ['sub'|'unsub', topic, tokens] */
    private array $log = [];

    /** @var list<string> topics a message was sent to */
    private array $topicSends = [];

    /** @var list<list<string>> device tokens of each multicast call */
    private array $multicasts = [];

    /** @var array<string, string> token => answer Firebase gives when subscribing it (default OK) */
    private array $subscribeAnswers = [];

    private bool $topicSendFails = false;

    private FirebaseService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();

        $messaging = Mockery::mock(Messaging::class);
        $messaging->shouldReceive('subscribeToTopic')->andReturnUsing(function ($topic, $tokens) {
            $this->subscribed[] = [$topic, $tokens];
            $this->log[] = ['sub', $topic, $tokens];

            return [$topic => collect($tokens)->mapWithKeys(fn ($t) => [$t => $this->subscribeAnswers[$t] ?? 'OK'])->all()];
        });
        $messaging->shouldReceive('unsubscribeFromTopic')->andReturnUsing(function ($topic, $tokens) {
            $this->unsubscribed[] = [$topic, $tokens];
            $this->log[] = ['unsub', $topic, $tokens];

            return [$topic => collect($tokens)->mapWithKeys(fn ($t) => [$t => 'OK'])->all()];
        });
        $messaging->shouldReceive('send')->andReturnUsing(function ($message) {
            if ($this->topicSendFails) {
                throw new RuntimeException('Firebase is down');
            }
            $this->topicSends[] = json_decode(json_encode($message), true)['topic'];

            return ['name' => 'projects/x/messages/1'];
        });
        $messaging->shouldReceive('sendMulticast')->andReturnUsing(function ($message, $tokens) {
            $this->multicasts[] = $tokens;

            return MulticastSendReport::withItems(array_map(fn ($t) => SendReport::success(MessageTarget::with(MessageTarget::TOKEN, $t), ['name' => 'projects/x/messages/1']), $tokens));
        });

        $this->service = new FirebaseService($messaging);
        $this->app->instance(FirebaseService::class, $this->service);
    }

    private function worker(string $token, ?string $department, ?int $factory = null): int
    {
        return $this->makeUser(3, ['factory_id' => $factory ?? $this->factory->id, 'department' => $department, 'remember_token' => $token, 'email' => uniqid().'@t.test'])->id;
    }

    private function sync(int $limit = 5000): array
    {
        return $this->service->topicSubscriptions()->sync($limit);
    }

    private function notice(array $overrides = []): object
    {
        return (object) ($overrides + [
            'id' => 7, 'title' => 'Fire drill', 'description' => 'Everyone meets at gate 2.', 'author' => 'HR',
            'date' => '2026-12-17 10:00:00', 'imageUrl' => 'notice.jpg', 'factory_id' => $this->factory->id,
            'departments' => 'Production', 'updated_at' => 'x', 'draft' => 0,
        ]);
    }

    private function delivery(): object
    {
        return DB::table('push_deliveries')->orderByDesc('id')->first();
    }

    private function topicsOf(int $userId): array
    {
        return json_decode(DB::table('push_subscriptions')->where('user_id', $userId)->value('topics'), true);
    }

    public function test_a_phone_is_subscribed_to_everyone_its_factory_and_its_department(): void
    {
        $id = $this->worker('tok-a', 'Production');

        $result = $this->sync();

        $expected = ['all', 'f'.$this->factory->id, PushTopics::department($this->factory->id, 'Production')];
        $this->assertSame(1, $result['subscribed']);
        $this->assertEqualsCanonicalizing($expected, array_column($this->subscribed, 0));
        $this->assertSame($expected, $this->topicsOf($id));
    }

    public function test_a_phone_that_is_already_subscribed_is_left_alone(): void
    {
        $this->worker('tok-a', 'Production');
        $this->sync();
        $calls = count($this->log);

        $result = $this->sync();

        $this->assertSame(0, $result['subscribed']);
        $this->assertCount($calls, $this->log);
    }

    public function test_phones_are_subscribed_in_one_call_per_topic_not_one_per_phone(): void
    {
        foreach (['a', 'b', 'c', 'd'] as $t) {
            $this->worker("tok-$t", 'Production');
        }

        $this->sync();

        $this->assertCount(3, $this->subscribed); // all, factory, department
        $this->assertEqualsCanonicalizing(['tok-a', 'tok-b', 'tok-c', 'tok-d'], $this->subscribed[0][1]);
    }

    public function test_a_changed_department_moves_the_phone_to_the_new_department_topic(): void
    {
        $id = $this->worker('tok-a', 'Production');
        $this->sync();
        $this->subscribed = $this->unsubscribed = [];

        DB::table('users')->where('id', $id)->update(['department' => 'Quality']);
        $this->sync();

        $old = PushTopics::department($this->factory->id, 'Production');
        $new = PushTopics::department($this->factory->id, 'Quality');
        $this->assertSame([[$old, ['tok-a']]], $this->unsubscribed);
        $this->assertContains($new, array_column($this->subscribed, 0));
        $this->assertContains($new, $this->topicsOf($id));
        $this->assertNotContains($old, $this->topicsOf($id));
    }

    public function test_a_phone_that_logged_out_is_unsubscribed_and_forgotten(): void
    {
        $id = $this->worker('tok-a', 'Production');
        $this->sync();
        $this->unsubscribed = [];

        DB::table('users')->where('id', $id)->update(['remember_token' => null]);
        $result = $this->sync();

        $this->assertSame(1, $result['unsubscribed']);
        $this->assertCount(3, $this->unsubscribed);
        $this->assertSame(0, DB::table('push_subscriptions')->count());
    }

    public function test_a_phone_that_changes_hands_is_taken_off_the_old_topics_before_it_joins_the_new_ones(): void
    {
        $first = $this->worker('tok-shared', 'Production');
        $this->sync();
        $this->log = [];

        // The mobile API, when someone else logs in on that phone, clears the token from the first account.
        DB::table('users')->where('id', $first)->update(['remember_token' => null]);
        $this->worker('tok-shared', 'Quality');
        $this->sync();

        $kinds = array_column($this->log, 0);
        $this->assertSame('unsub', $kinds[0]);
        $this->assertSame(['unsub', 'sub'], array_values(array_unique($kinds)));
        $this->assertSame($this->factory->id, DB::table('push_subscriptions')->where('token', 'tok-shared')->value('factory_id'));
        $this->assertSame(1, DB::table('push_subscriptions')->count());
    }

    public function test_a_token_firebase_says_is_dead_is_cleared_and_not_recorded(): void
    {
        $id = $this->worker('tok-dead', 'Production');
        $this->subscribeAnswers['tok-dead'] = 'NOT_FOUND';

        $result = $this->sync();

        $this->assertSame(0, $result['subscribed']);
        $this->assertSame(1, $result['cleared']);
        $this->assertNull(DB::table('users')->where('id', $id)->value('remember_token'));
        $this->assertSame(0, DB::table('push_subscriptions')->count());
    }

    public function test_a_temporary_firebase_error_leaves_the_phone_for_the_next_run(): void
    {
        $id = $this->worker('tok-a', 'Production');
        $this->subscribeAnswers['tok-a'] = 'INTERNAL';

        $this->assertSame(0, $this->sync()['subscribed']);
        $this->assertNotNull(DB::table('users')->where('id', $id)->value('remember_token'));

        $this->subscribeAnswers = [];
        $this->assertSame(1, $this->sync()['subscribed']);
    }

    public function test_subscribed_phones_get_one_call_per_topic_and_the_rest_get_the_per_device_push(): void
    {
        $this->worker('tok-sub-1', 'Production');
        $this->worker('tok-sub-2', 'Production');
        $this->sync();
        $this->worker('tok-new', 'Production');       // logged in a moment ago, not subscribed yet
        $this->worker('tok-other', 'Quality');         // another department: not in the audience
        $this->sync();                                  // subscribes tok-new and tok-other too
        $this->worker('tok-later', 'Production');      // still pending

        $this->service->pushNotification('ViewNoticeScreen', $this->notice());

        $this->assertSame([PushTopics::department($this->factory->id, 'Production')], $this->topicSends);
        $this->assertSame([['tok-later']], $this->multicasts);
        $delivery = $this->delivery();
        $this->assertSame(4, (int) $delivery->recipients);        // 3 by topic + 1 by device
        $this->assertSame(3, (int) $delivery->topic_recipients);
        $this->assertSame([4, 0], [(int) $delivery->sent, (int) $delivery->failed]);
        $this->assertSame([PushTopics::department($this->factory->id, 'Production')], json_decode($delivery->topics, true));
    }

    public function test_a_big_audience_that_is_subscribed_costs_one_firebase_call(): void
    {
        $rows = [];
        for ($i = 0; $i < 1100; $i++) {
            $rows[] = ['name' => "W$i", 'email' => "w$i@bulk.test", 'password' => 'x', 'roleId' => 3, 'factory_id' => $this->factory->id, 'department' => 'Production', 'remember_token' => "tok-$i", 'created_at' => now(), 'updated_at' => now()];
        }
        foreach (array_chunk($rows, 300) as $chunk) {
            DB::table('users')->insert($chunk);
        }
        $this->sync(5000);
        $this->assertSame(1100, DB::table('push_subscriptions')->count());

        $this->service->pushNotification('ViewNoticeScreen', $this->notice());

        $this->assertCount(1, $this->topicSends);   // before: 1100 devices = 3 jobs and 1100 HTTP calls
        $this->assertSame([], $this->multicasts);
        $this->assertSame([1100, 1100, 0], [(int) $this->delivery()->recipients, (int) $this->delivery()->sent, (int) $this->delivery()->failed]);
    }

    public function test_a_person_is_never_notified_both_ways(): void
    {
        $this->worker('tok-a', 'Production');
        $this->sync();

        $this->service->pushNotification('ViewNoticeScreen', $this->notice());

        $this->assertCount(1, $this->topicSends);
        $this->assertSame([], $this->multicasts);
    }

    public function test_a_platform_wide_item_goes_to_the_everyone_topic(): void
    {
        $this->worker('tok-a', 'Production');
        $this->worker('tok-f', 'Anything', $this->otherFactory->id);
        $this->sync();

        $this->service->pushNotification('ViewNoticeScreen', $this->notice(['factory_id' => 0, 'departments' => null]));

        $this->assertSame(['all'], $this->topicSends);
        $this->assertSame([], $this->multicasts);
    }

    public function test_an_item_for_a_whole_factory_goes_to_its_factory_topic(): void
    {
        $this->worker('tok-a', 'Production');
        $this->worker('tok-b', 'Quality');
        $this->worker('tok-f', 'Production', $this->otherFactory->id);
        $this->sync();

        $this->service->pushNotification('ViewNoticeScreen', $this->notice([
            'factory_id' => -1, 'departments' => null,
            'audience' => [['factory_id' => $this->factory->id, 'departments' => null, 'all' => true]],
        ]));

        $this->assertSame(['f'.$this->factory->id], $this->topicSends);
        $this->assertSame(2, (int) $this->delivery()->topic_recipients);
    }

    public function test_nobody_subscribed_means_no_topic_call_and_the_old_behaviour(): void
    {
        $this->worker('tok-a', 'Production');

        $this->service->pushNotification('ViewNoticeScreen', $this->notice());

        $this->assertSame([], $this->topicSends);
        $this->assertSame([['tok-a']], $this->multicasts);
        $this->assertSame(0, (int) $this->delivery()->topic_recipients);
    }

    public function test_an_item_with_no_departments_still_reaches_nobody(): void
    {
        $this->worker('tok-a', 'Production');
        $this->sync();

        $this->service->pushNotification('ViewNoticeScreen', $this->notice(['departments' => '']));

        $this->assertSame([], $this->topicSends);
        $this->assertSame([], $this->multicasts);
    }

    public function test_a_failed_topic_call_is_counted_and_the_per_device_push_still_goes_out(): void
    {
        $this->worker('tok-a', 'Production');
        $this->sync();
        $this->worker('tok-b', 'Production');
        $this->topicSendFails = true;

        $this->service->pushNotification('ViewNoticeScreen', $this->notice());

        $this->assertSame([['tok-b']], $this->multicasts);
        $delivery = $this->delivery();
        $this->assertSame([2, 1, 1], [(int) $delivery->recipients, (int) $delivery->sent, (int) $delivery->failed]);
    }

    public function test_the_notification_asks_for_high_priority(): void
    {
        $captured = null;
        $messaging = Mockery::mock(Messaging::class);
        $messaging->shouldReceive('sendMulticast')->andReturnUsing(function ($message, $tokens) use (&$captured) {
            $captured = json_decode(json_encode($message), true);

            return MulticastSendReport::withItems(array_map(fn ($t) => SendReport::success(MessageTarget::with(MessageTarget::TOKEN, $t), []), $tokens));
        });
        $service = new FirebaseService($messaging);
        $this->app->instance(FirebaseService::class, $service);
        $this->worker('tok-a', 'Production');

        $service->pushNotification('ViewNoticeScreen', $this->notice());

        $this->assertSame('high', $captured['android']['priority']);
        $this->assertInstanceOf(CloudMessage::class, CloudMessage::fromArray($captured + ['topic' => 'all']));
    }
}
