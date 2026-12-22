<?php

namespace Tests\Feature;

use App\Jobs\SendChatPush;
use App\Jobs\SendContentPush;
use App\Jobs\SendPushChunk;
use App\Services\FirebaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Exception\Messaging\NotFound;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\MessageTarget;
use Kreait\Firebase\Messaging\MulticastSendReport;
use Kreait\Firebase\Messaging\SendReport;
use Mockery;
use RuntimeException;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

/**
 * The real push service against a fake Firebase connection. Publishing only queues work; the tests use the sync queue,
 * so the workers' jobs have run when the call returns, and what happened is read from the `push_deliveries` row.
 */
class PushNotificationTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    /** @var array<int, array{0: CloudMessage, 1: array<int, string>}> every sendMulticast call */
    private array $calls = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    /** A service whose Firebase answers with `$answer(tokens, callNumber)` (default: everything delivered). */
    private function service(?callable $answer = null): FirebaseService
    {
        $messaging = Mockery::mock(Messaging::class);
        $messaging->shouldReceive('sendMulticast')->andReturnUsing(function ($message, $tokens) use ($answer) {
            $this->calls[] = [$message, $tokens];

            return $answer ? $answer($tokens, count($this->calls)) : $this->delivered($tokens);
        });

        // The queued jobs resolve the service from the container.
        return tap(new FirebaseService($messaging), fn ($service) => $this->app->instance(FirebaseService::class, $service));
    }

    /** The newest delivery record: [recipients, sent, failed, pruned] plus the row itself. */
    private function delivery(): object
    {
        return DB::table('push_deliveries')->orderByDesc('id')->first();
    }

    private function counts(object $row): array
    {
        return [(int) $row->recipients, (int) $row->sent, (int) $row->failed, (int) $row->pruned];
    }

    private function target(string $token): MessageTarget
    {
        return MessageTarget::with(MessageTarget::TOKEN, $token);
    }

    private function delivered(array $tokens): MulticastSendReport
    {
        return MulticastSendReport::withItems(array_map(fn ($t) => SendReport::success($this->target($t), ['name' => 'projects/x/messages/1']), $tokens));
    }

    private function worker(string $token, ?string $department, ?int $factory = null): void
    {
        $this->makeUser(3, ['factory_id' => $factory ?? $this->factory->id, 'department' => $department, 'remember_token' => $token, 'email' => uniqid().'@t.test']);
    }

    private function notice(array $overrides = []): object
    {
        return (object) ($overrides + [
            'id' => 7, 'title' => 'Fire drill', 'description' => 'Everyone meets at gate 2.', 'author' => 'HR',
            'date' => '2026-12-17 10:00:00', 'imageUrl' => 'notice.jpg', 'factory_id' => $this->factory->id,
            'departments' => 'Production,       Finishing', 'updated_at' => 'x', 'draft' => 0,
        ]);
    }

    private function tokensSent(): array
    {
        return collect($this->calls)->pluck(1)->flatten()->sort()->values()->all();
    }

    /** What the message carries once serialised. */
    private function payload(int $call = 0): array
    {
        return json_decode(json_encode($this->calls[$call][0]), true);
    }

    public function test_only_workers_of_the_chosen_departments_with_a_device_token_are_notified(): void
    {
        $this->worker('tok-a', 'Production');
        $this->worker('tok-b', ' production ');   // spacing and case in the stored department
        $this->worker('tok-c', 'Finishing');
        $this->worker('tok-d', 'Quality');          // not in the audience
        $this->makeUser(3, ['factory_id' => $this->factory->id, 'department' => 'Production', 'email' => 'notoken@t.test']); // no device
        $this->worker('tok-f', 'Production', $this->otherFactory->id); // another factory

        $this->service()->pushNotification('ViewNoticeScreen', $this->notice());

        $this->assertSame(['tok-a', 'tok-b', 'tok-c'], $this->tokensSent());
        $this->assertSame([3, 3, 0, 0], $this->counts($this->delivery()));
    }

    public function test_a_platform_wide_item_goes_to_every_device(): void
    {
        $this->worker('tok-a', 'Production');
        $this->worker('tok-f', 'Anything', $this->otherFactory->id);

        $this->service()->pushNotification('ViewNoticeScreen', $this->notice(['factory_id' => 0, 'departments' => null]));

        $this->assertSame(['tok-a', 'tok-f'], $this->tokensSent());
    }

    public function test_an_item_without_departments_reaches_nobody_and_a_shared_device_is_notified_once(): void
    {
        $this->worker('tok-a', 'Production');
        $this->worker('tok-a', 'Production'); // the same phone on two accounts

        $this->service()->pushNotification('ViewNoticeScreen', $this->notice(['departments' => '']));
        $this->assertSame([], $this->calls);

        $this->service()->pushNotification('ViewNoticeScreen', $this->notice());
        $this->assertSame(['tok-a'], $this->tokensSent());
    }

    public function test_a_big_audience_is_sent_in_chunks_of_500(): void
    {
        $rows = [];
        for ($i = 0; $i < 1100; $i++) {
            $rows[] = ['name' => "W$i", 'email' => "w$i@bulk.test", 'password' => 'x', 'roleId' => 3, 'factory_id' => $this->factory->id, 'department' => 'Production', 'remember_token' => "tok-$i", 'created_at' => now(), 'updated_at' => now()];
        }
        foreach (array_chunk($rows, 300) as $chunk) {
            DB::table('users')->insert($chunk);
        }

        $this->service()->pushNotification('ViewNoticeScreen', $this->notice());

        $this->assertSame([500, 500, 100], array_map(fn ($call) => count($call[1]), $this->calls));
        $this->assertSame([1100, 1100], array_slice($this->counts($this->delivery()), 0, 2));
    }

    public function test_a_chunk_that_fails_is_counted_and_the_rest_are_still_sent(): void
    {
        $rows = [];
        for ($i = 0; $i < 1100; $i++) {
            $rows[] = ['name' => "W$i", 'email' => "w$i@bulk.test", 'password' => 'x', 'roleId' => 3, 'factory_id' => $this->factory->id, 'department' => 'Production', 'remember_token' => "tok-$i", 'created_at' => now(), 'updated_at' => now()];
        }
        foreach (array_chunk($rows, 300) as $chunk) {
            DB::table('users')->insert($chunk);
        }

        $service = $this->service(function ($tokens, $call) {
            if ($call === 1) {
                throw new RuntimeException('Firebase is down');
            }

            return $this->delivered($tokens);
        });
        $service->pushNotification('ViewNoticeScreen', $this->notice());

        $this->assertCount(3, $this->calls);
        $this->assertSame([1100, 600, 500], array_slice($this->counts($this->delivery()), 0, 3));
    }

    public function test_dead_tokens_are_cleared_and_everything_is_counted_and_recorded(): void
    {
        foreach (['tok-ok', 'tok-gone', 'tok-bad', 'tok-err'] as $token) {
            $this->worker($token, 'Production');
        }

        $service = $this->service(fn ($tokens) => MulticastSendReport::withItems([
            SendReport::success($this->target('tok-ok'), ['name' => 'm']),
            SendReport::failure($this->target('tok-gone'), NotFound::becauseTokenNotFound('tok-gone')),            // uninstalled
            SendReport::failure($this->target('tok-bad'), new RuntimeException('The registration token is not a valid FCM registration token')),
            SendReport::failure($this->target('tok-err'), new RuntimeException('Internal error')),                // might work next time
        ]));
        $service->pushNotification('ViewNoticeScreen', $this->notice());

        $this->assertSame([4, 1, 3, 2], $this->counts($this->delivery()));
        $kept = DB::table('users')->whereNotNull('remember_token')->orderBy('remember_token')->pluck('remember_token')->all();
        $this->assertSame(['tok-err', 'tok-ok'], $kept);

        $row = DB::table('push_deliveries')->first();
        $this->assertSame(['ViewNoticeScreen', 7, $this->factory->id, 4, 1, 3, 2], [$row->screen, (int) $row->item_id, (int) $row->factory_id, $row->recipients, $row->sent, $row->failed, $row->pruned]);
    }

    public function test_the_payload_carries_only_what_the_app_reads_and_a_short_body(): void
    {
        $this->worker('tok-a', 'Production');

        $this->service()->pushNotification('ViewNoticeScreen', $this->notice(['description' => "A short notice.\n\n<b>Be on time.</b>"]));

        $message = $this->payload();
        $item = json_decode($message['data']['item'], true);
        $this->assertEqualsCanonicalizing(['id', 'title', 'description', 'date', 'imageUrl', 'author', 'departments', 'factory_id'], array_keys($item));
        $this->assertSame("A short notice.\n\n<b>Be on time.</b>", $item['description']); // intact for the app to show
        $this->assertSame('A short notice. Be on time.', $message['notification']['body']);
        $this->assertArrayNotHasKey('truncated', $message['data']);
        $this->assertSame('ViewNoticeScreen', $message['data']['screen']);
    }

    public function test_a_very_long_notice_is_cut_to_fit_instead_of_being_refused(): void
    {
        $this->worker('tok-a', 'Production');
        $long = str_repeat('Safety first. ', 300); // about 4,200 characters

        $this->service()->pushNotification('ViewNoticeScreen', $this->notice(['description' => $long]));

        $message = $this->payload();
        $item = json_decode($message['data']['item'], true);
        $size = strlen(json_encode(['notification' => $message['notification'], 'data' => $message['data']], JSON_UNESCAPED_UNICODE));
        $this->assertLessThanOrEqual(3500, $size);
        $this->assertSame('1', $message['data']['truncated']);
        $this->assertTrue((bool) $this->delivery()->shortened);
        $this->assertStringEndsWith('…', $item['description']);
        $this->assertStringStartsWith('Safety first.', $item['description']);
        $this->assertSame(7, $item['id']);
        $this->assertLessThanOrEqual(141, mb_strlen($message['notification']['body']));
    }

    public function test_the_formatted_text_travels_with_the_item_and_is_the_first_thing_dropped_when_it_does_not_fit(): void
    {
        $this->worker('tok-a', 'Production');
        $html = '<h2>Safety</h2><p>Wear <strong>helmets</strong>.</p>';

        $this->service()->pushNotification('ViewNoticeScreen', $this->notice(['description' => "Safety\n\nWear helmets.", 'description_html' => $html]));
        $item = json_decode($this->payload()['data']['item'], true);
        $this->assertSame($html, $item['description_html']);
        $this->assertSame("Safety\n\nWear helmets.", $item['description']);
        $this->assertArrayNotHasKey('truncated', $this->payload()['data']);

        // Too big with its formatting: the plain text is sent whole, never a half-cut tag.
        $this->calls = [];
        $plain = str_repeat('Safety first. ', 120);
        $this->service()->pushNotification('ViewNoticeScreen', $this->notice(['description' => $plain, 'description_html' => '<p>'.str_repeat('<strong>Safety</strong> first. ', 120).'</p>']));
        $item = json_decode($this->payload()['data']['item'], true);
        $this->assertArrayNotHasKey('description_html', $item);
        $this->assertSame($plain, $item['description']);
        $this->assertSame('1', $this->payload()['data']['truncated']);
    }

    public function test_multibyte_text_is_measured_in_bytes_and_stays_valid(): void
    {
        $this->worker('tok-a', 'Production');
        $bengali = str_repeat('নিরাপত্তা সবার আগে। ', 150);

        $this->service()->pushNotification('ViewNoticeScreen', $this->notice(['description' => $bengali, 'title' => 'গুরুত্বপূর্ণ বিজ্ঞপ্তি']));

        $message = $this->payload();
        $size = strlen(json_encode(['notification' => $message['notification'], 'data' => $message['data']], JSON_UNESCAPED_UNICODE));
        $this->assertLessThanOrEqual(3500, $size);
        $item = json_decode($message['data']['item'], true);
        $this->assertNotNull($item);
        $this->assertTrue(mb_check_encoding($item['description'], 'UTF-8'));
        $this->assertStringStartsWith('নিরাপত্তা', $item['description']);
    }

    public function test_quizzes_and_surveys_push_only_an_id_and_title(): void
    {
        $this->worker('tok-a', 'Production');

        $this->service()->pushNotification('survey', (object) ['id' => 3, 'title' => 'Safety quiz', 'author' => 'HR', 'departments' => 'Production', 'factory_id' => $this->factory->id, 'endDate' => '2027-01-01', 'draft' => 0]);

        $item = json_decode($this->payload()['data']['item'], true);
        $this->assertSame(['id' => 3, 'title' => 'Safety quiz'], $item);
        $this->assertSame('You have a new Survey', $this->payload()['notification']['body']);
    }

    public function test_an_item_sent_to_several_factories_reaches_only_the_chosen_departments_of_each(): void
    {
        $this->worker('tok-prod', 'Production');                       // chosen: Demo Garments / Production
        $this->worker('tok-fin', 'Finishing');                        // same factory, other department: not chosen
        $this->worker('tok-sew', 'Sewing', $this->otherFactory->id);  // whole other factory
        $this->worker('tok-nobody', null, $this->otherFactory->id);   // a worker with no department still belongs to a whole factory
        $third = $this->makeFactory('Third Mill');
        $this->worker('tok-third', 'Production', $third->id);         // a factory that was not chosen

        $item = $this->notice(['factory_id' => -1, 'departments' => null, 'by_platform' => 1]);
        $item->audience = [
            ['factory_id' => $this->factory->id, 'departments' => 'Production', 'all' => false],
            ['factory_id' => $this->otherFactory->id, 'departments' => null, 'all' => true],
        ];

        $this->service()->fanOutNotification('ViewNoticeScreen', $item);

        $this->assertSame(['tok-nobody', 'tok-prod', 'tok-sew'], $this->tokensSent());
    }

    public function test_the_super_admin_sending_a_grievance_notifies_the_worker_with_a_title_of_its_own(): void
    {
        $this->worker('tok-mine', 'Production');
        $userId = DB::table('users')->where('remember_token', 'tok-mine')->value('id');

        $this->service()->deliverChat('ViewTicketScreen', (object) ['id' => 5, 'user_id' => $userId, 'title' => 'Shoes', 'by_platform' => 1], FirebaseService::CHAT_SENT);

        $message = $this->payload();
        $this->assertSame('Super Admin', $message['notification']['title']);
        $this->assertSame('The Super Admin sent you a grievance', $message['notification']['body']);
        $this->assertSame('sent', $message['data']['event']);
        $this->assertSame(1, json_decode($message['data']['item'], true)['by_platform']);
    }

    public function test_a_chat_reply_goes_to_the_worker_who_raised_the_grievance(): void
    {
        $this->worker('tok-mine', 'Production');
        $this->worker('tok-other', 'Production');
        $userId = DB::table('users')->where('remember_token', 'tok-mine')->value('id');

        $this->service()->pushChat('ViewTicketScreen', (object) [
            'id' => 9, 'user_id' => $userId, 'ticket_number' => 'RES-9', 'topic' => 'Safety', 'title' => 'Exit blocked',
            'details' => str_repeat('The exit is blocked. ', 250), 'status' => 'open', 'anonymus' => 1, 'imageUrl' => 'ticket.jpg',
            'created_at' => '2026-12-17 09:00:00', 'secret' => 'not sent',
        ]);

        $this->assertSame(['tok-mine'], $this->tokensSent());
        $message = $this->payload();
        $item = json_decode($message['data']['item'], true);
        $this->assertArrayNotHasKey('secret', $item);
        $this->assertSame('RES-9', $item['ticket_number']);
        $this->assertSame('1', $message['data']['truncated']);
        $this->assertSame(0, DB::table('push_deliveries')->count()); // chat replies are not logged as deliveries
    }

    public function test_chat_pushes_say_what_happened_and_only_replies_and_closing_show_a_notification(): void
    {
        $this->worker('tok-mine', 'Production');
        $userId = DB::table('users')->where('remember_token', 'tok-mine')->value('id');
        $ticket = (object) ['id' => 9, 'user_id' => $userId, 'ticket_number' => 'RES-9', 'topic' => 'Safety', 'title' => 'Exit blocked', 'details' => 'x', 'status' => 'open', 'anonymus' => 1, 'imageUrl' => 'ticket.jpg', 'created_at' => '2026-12-17 09:00:00'];
        $service = $this->service();

        $service->pushChat('ViewTicketScreen', $ticket);
        $service->pushChat('ViewTicketScreen', $ticket, FirebaseService::CHAT_CLOSED);
        $service->pushChat('ViewTicketScreen', $ticket, FirebaseService::CHAT_EDITED);
        $service->pushChat('ViewTicketScreen', $ticket, FirebaseService::CHAT_DELETED);

        $reply = $this->payload(0);
        $this->assertSame('reply', $reply['data']['event']);
        $this->assertSame('You got a reply from admin for your ticket', $reply['notification']['body']);

        $closed = $this->payload(1);
        $this->assertSame('closed', $closed['data']['event']);
        $this->assertSame('Your grievance has been closed', $closed['notification']['body']);

        foreach ([2 => 'edited', 3 => 'deleted'] as $call => $event) {
            $silent = $this->payload($call);
            $this->assertSame($event, $silent['data']['event']);
            $this->assertSame('ViewTicketScreen', $silent['data']['screen']);
            $this->assertSame(9, json_decode($silent['data']['item'], true)['id']);
            // Nothing in the tray, but a running app gets it at once.
            $this->assertArrayNotHasKey('notification', $silent);
            $this->assertSame('high', $silent['android']['priority']);
            $this->assertSame(1, $silent['apns']['payload']['aps']['content-available']);
        }
    }

    public function test_without_firebase_credentials_nothing_is_attempted_and_nothing_breaks(): void
    {
        config(['services.firebase.credentials' => null]);
        $this->worker('tok-a', 'Production');

        $this->app->instance(FirebaseService::class, new FirebaseService);
        app(FirebaseService::class)->pushNotification('ViewNoticeScreen', $this->notice());

        $this->assertSame(0, DB::table('push_deliveries')->count());
    }

    public function test_publishing_only_queues_a_small_job_and_sends_nothing_itself(): void
    {
        Queue::fake();
        $this->worker('tok-a', 'Production');
        $service = $this->service();

        $service->pushNotification('ViewNoticeScreen', $this->notice(['secret' => 'not queued', 'description' => 'Body']));
        $service->pushChat('ViewTicketScreen', (object) ['id' => 9, 'user_id' => 1, 'title' => 'Exit blocked', 'details' => 'x', 'secret' => 'not queued']);

        $this->assertSame([], $this->calls);
        $this->assertSame(0, DB::table('push_deliveries')->count());
        Queue::assertPushedOn('push', SendContentPush::class, function (SendContentPush $job) {
            return $job->screen === 'ViewNoticeScreen' && $job->item['title'] === 'Fire drill' && ! array_key_exists('secret', $job->item);
        });
        Queue::assertPushedOn('push', SendChatPush::class, fn (SendChatPush $job) => ! array_key_exists('secret', $job->ticket));
    }

    public function test_the_audience_is_split_into_chunk_jobs_that_any_worker_can_send(): void
    {
        $rows = [];
        for ($i = 0; $i < 1100; $i++) {
            $rows[] = ['name' => "W$i", 'email' => "w$i@bulk.test", 'password' => 'x', 'roleId' => 3, 'factory_id' => $this->factory->id, 'department' => 'Production', 'remember_token' => "tok-$i", 'created_at' => now(), 'updated_at' => now()];
        }
        foreach (array_chunk($rows, 300) as $chunk) {
            DB::table('users')->insert($chunk);
        }
        $service = $this->service();

        // Only the coordinator runs; the chunks it queues are held back.
        Queue::fake([SendPushChunk::class]);
        $service->pushNotification('ViewNoticeScreen', $this->notice());

        Queue::assertPushedOn('push', SendPushChunk::class);
        Queue::assertPushed(SendPushChunk::class, 3);
        $this->assertSame([], $this->calls);
        $row = $this->delivery();
        $this->assertSame(['sending', 1100, 3, 0], [$row->status, (int) $row->recipients, (int) $row->chunks_total, (int) $row->chunks_done]);

        // Three different workers each send one chunk; the last one to finish closes the delivery.
        $jobs = Queue::pushed(SendPushChunk::class);
        $this->assertSame([500, 500, 100], $jobs->map(fn (SendPushChunk $job) => count($job->tokens))->all());
        foreach ($jobs as $position => $job) {
            $job->handle($service);
            $this->assertSame($position === 2 ? 'completed' : 'sending', $this->delivery()->status);
        }
        $this->assertSame([1100, 1100, 0, 0], $this->counts($this->delivery()));
        $this->assertNotNull($this->delivery()->finished_at);
    }

    public function test_a_chunk_that_never_gets_through_is_counted_as_failed_so_the_delivery_still_closes(): void
    {
        $this->worker('tok-a', 'Production');
        $service = $this->service(fn () => throw new RuntimeException('Firebase is down'));

        Queue::fake([SendPushChunk::class]);
        $service->pushNotification('ViewNoticeScreen', $this->notice());
        $job = Queue::pushed(SendPushChunk::class)->first();

        // First attempt: the exception goes back to the queue, which retries after the backoff.
        try {
            $job->handle($service);
            $this->fail('A non-final attempt must let the queue retry.');
        } catch (RuntimeException $e) {
            $this->assertSame('sending', $this->delivery()->status);
        }
        $this->assertSame([15, 60], $job->backoff());

        // Every attempt used up: the queue calls failed().
        $job->failed(new RuntimeException('Firebase is down'));
        $this->assertSame([1, 0, 1, 0], $this->counts($this->delivery()));
        $this->assertSame('completed', $this->delivery()->status);
    }
}
