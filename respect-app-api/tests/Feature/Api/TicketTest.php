<?php

namespace Tests\Feature\Api;

use App\Models\Ticket;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\Support\Fixtures;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use DatabaseTransactions, Fixtures, TicketFixtures;

    private function payload(array $overrides = []): array
    {
        return $overrides + ['topic' => 'WorkingHours', 'title' => 'Overtime', 'details' => 'Forced to stay late.'];
    }

    private function multipartHeaders($user, array $extra = []): array
    {
        return $this->bearer($user) + ['Accept' => 'application/json'] + $extra;
    }

    public function test_tickets_require_authentication(): void
    {
        $this->getJson('/api/v1/tickets')->assertUnauthorized();
        $this->postJson('/api/v1/tickets', $this->payload())->assertUnauthorized();
        $this->getJson('/api/v1/tickets/1')->assertUnauthorized();
    }

    public function test_create_assigns_number_status_factory_and_auto_reply(): void
    {
        $user = $this->makeUser();
        DB::table('tickets')->insert(['topic' => 'x', 'title' => 'x', 'details' => 'x', 'user_id' => $user->id, 'status' => 'open']);
        DB::table('tickets')->where('title', 'x')->delete();

        $response = $this->postJson('/api/v1/tickets', $this->payload(['anonymous' => true, 'user_id' => 999, 'factory_id' => 999]), $this->bearer($user))
            ->assertCreated()
            ->assertJsonPath('data.topic', 'WorkingHours')
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.anonymous', true)
            ->assertJsonPath('data.image_url', null);

        $id = $response->json('data.id');
        $this->assertMatchesRegularExpression('/^RES-\d{6}$/', $response->json('data.number'));
        $this->assertSame(Ticket::numberFor($id), $response->json('data.number'));

        $row = DB::table('tickets')->find($id);
        $this->assertSame($user->id, (int) $row->user_id);
        $this->assertSame($user->factory_id, (int) $row->factory_id);
        // Stored with the app's original meaning, which the dashboard reads: 0 = anonymous, 1 = disclosed.
        $this->assertSame(0, (int) $row->anonymus);

        $reply = DB::table('ticket_responses')->where('ticket_id', $id)->get();
        $this->assertCount(1, $reply);
        $this->assertSame('admin', $reply[0]->from);
        $this->assertSame(config('respect.tickets.auto_reply'), $reply[0]->response);
    }

    public function test_number_format_is_zero_padded(): void
    {
        $this->assertSame('RES-000123', Ticket::numberFor(123));
    }

    public function test_anonymous_accepts_boolean_like_values(): void
    {
        $user = $this->makeUser();
        foreach ([[true, true], [false, false], [1, true], [0, false], ['1', true], ['0', false]] as [$sent, $expected]) {
            $this->postJson('/api/v1/tickets', $this->payload(['anonymous' => $sent]), $this->bearer($user))
                ->assertCreated()->assertJsonPath('data.anonymous', $expected);
        }
        $this->postJson('/api/v1/tickets', $this->payload(['anonymous' => 'maybe']), $this->bearer($user))
            ->assertStatus(422)->assertJsonValidationErrors('anonymous');
        $this->postJson('/api/v1/tickets', $this->payload(), $this->bearer($user))
            ->assertCreated()->assertJsonPath('data.anonymous', false);
    }

    public function test_validation_rules(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $user = $this->makeUser();
        $headers = $this->bearer($user);

        $this->postJson('/api/v1/tickets', [], $headers)
            ->assertStatus(422)->assertJsonValidationErrors(['topic', 'title', 'details']);
        $this->postJson('/api/v1/tickets', $this->payload(['topic' => 'Harassment / Abuse']), $headers)
            ->assertStatus(422)->assertJsonValidationErrors('topic');
        $this->postJson('/api/v1/tickets', $this->payload(['title' => str_repeat('a', 201)]), $headers)
            ->assertStatus(422)->assertJsonValidationErrors('title');
        $this->postJson('/api/v1/tickets', $this->payload(['details' => str_repeat('a', 4001)]), $headers)
            ->assertStatus(422)->assertJsonValidationErrors('details');
        $this->postJson('/api/v1/tickets', $this->payload(['title' => str_repeat('a', 200), 'details' => str_repeat('a', 4000)]), $headers)
            ->assertCreated();
        $this->assertSame(1, DB::table('tickets')->count());

        foreach (config('respect.tickets.topics') as $topic) {
            $this->postJson('/api/v1/tickets', $this->payload(['topic' => $topic]), $headers)->assertCreated();
        }
    }

    public function test_image_upload_is_validated_and_stored(): void
    {
        $user = $this->makeUser();
        config(['respect.images.disk_path' => sys_get_temp_dir().'/respect-ticket-images-'.uniqid()]);
        $headers = $this->multipartHeaders($user);

        $this->post('/api/v1/tickets', $this->payload(['image' => UploadedFile::fake()->create('evil.php', 10, 'text/x-php')]), $headers)
            ->assertStatus(422)->assertJsonValidationErrors('image');
        $this->post('/api/v1/tickets', $this->payload(['image' => UploadedFile::fake()->create('evil.png', 10, 'text/x-php')]), $headers)
            ->assertStatus(422)->assertJsonValidationErrors('image');
        $this->post('/api/v1/tickets', $this->payload(['image' => UploadedFile::fake()->image('big.png')->size(6000)]), $headers)
            ->assertStatus(422)->assertJsonValidationErrors('image');
        $this->assertSame(0, DB::table('tickets')->count());

        $response = $this->post('/api/v1/tickets', $this->payload(['image' => UploadedFile::fake()->image('proof.jpg', 100, 100), 'anonymous' => '1']), $headers)
            ->assertCreated()->assertJsonPath('data.anonymous', true);

        $stored = DB::table('tickets')->value('imageUrl');
        $this->assertMatchesRegularExpression('/^ticket-[0-9a-f-]{36}\.jpg$/', $stored);
        $this->assertFileExists(config('respect.images.disk_path').'/'.$stored);
        $this->assertStringEndsWith('/'.$stored, $response->json('data.image_url'));
    }

    public function test_stored_image_is_removed_when_the_insert_fails(): void
    {
        $user = $this->makeUser();
        config(['respect.images.disk_path' => $dir = sys_get_temp_dir().'/respect-ticket-images-'.uniqid()]);
        // Fail the auto reply insert, i.e. after the image was stored and the ticket row was written.
        DB::listen(function ($query) {
            if (str_contains($query->sql, 'insert into `ticket_responses`')) {
                throw new \RuntimeException('boom');
            }
        });

        // A real temp file: the fake image keeps its handle open, which blocks deleting it on Windows.
        $path = tempnam(sys_get_temp_dir(), 'png');
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
        $image = new UploadedFile($path, 'a.png', 'image/png', null, true);

        $this->withoutExceptionHandling();
        try {
            $this->post('/api/v1/tickets', $this->payload(['image' => $image]), $this->multipartHeaders($user));
            $this->fail('expected failure');
        } catch (\RuntimeException) {
            // expected
        }

        $this->assertSame(0, DB::table('tickets')->count(), 'transaction rolled back');
        $this->assertSame([], File::exists($dir) ? File::files($dir) : []);
    }

    public function test_idempotent_create_returns_the_same_ticket(): void
    {
        $user = $this->makeUser();
        $headers = $this->bearer($user) + ['Idempotency-Key' => 'ticket-key-0001'];

        $first = $this->postJson('/api/v1/tickets', $this->payload(), $headers)->assertCreated();
        $second = $this->postJson('/api/v1/tickets', $this->payload(), $headers)->assertCreated()
            ->assertHeader('Idempotency-Replayed', 'true');

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, DB::table('tickets')->count());
        $this->assertSame(1, DB::table('ticket_responses')->count());
    }

    public function test_list_is_own_only_newest_first_and_paginated(): void
    {
        $user = $this->makeUser();
        $other = $this->makeUser();
        $ids = [];
        foreach (range(1, 5) as $i) {
            $ids[] = $this->ticketFor($user, ['title' => "T{$i}", 'ticket_number' => Ticket::numberFor($i)])->id;
        }
        $this->ticketFor($other);

        $page1 = $this->getJson('/api/v1/tickets?per_page=2', $this->bearer($user))->assertOk()
            ->assertJsonPath('meta.per_page', 2)->assertJsonPath('meta.has_more', true);
        $this->assertSame([$ids[4], $ids[3]], array_column($page1->json('data'), 'id'));

        $page2 = $this->getJson('/api/v1/tickets?per_page=2&cursor='.$page1->json('meta.next_cursor'), $this->bearer($user))->assertOk();
        $this->assertSame([$ids[2], $ids[1]], array_column($page2->json('data'), 'id'));

        $page3 = $this->getJson('/api/v1/tickets?per_page=2&cursor='.$page2->json('meta.next_cursor'), $this->bearer($user))->assertOk()
            ->assertJsonPath('meta.has_more', false)->assertJsonPath('meta.next_cursor', null);
        $this->assertSame([$ids[0]], array_column($page3->json('data'), 'id'));
    }

    public function test_list_is_empty_for_a_user_without_tickets(): void
    {
        $this->getJson('/api/v1/tickets', $this->bearer($this->makeUser()))->assertOk()
            ->assertJsonPath('data', [])->assertJsonPath('meta.has_more', false);
    }

    public function test_page_exactly_full_has_no_more(): void
    {
        $user = $this->makeUser();
        foreach (range(1, 3) as $i) {
            $this->ticketFor($user);
        }
        $this->getJson('/api/v1/tickets?per_page=3', $this->bearer($user))->assertOk()
            ->assertJsonCount(3, 'data')->assertJsonPath('meta.has_more', false);
    }

    public function test_list_exposes_last_message_at_and_shape(): void
    {
        $factory = $this->makeFactory(['time_zone' => 'Asia/Dhaka']);
        $user = $this->makeUser([], $factory);
        $ticket = $this->ticketFor($user, ['topic' => 'Harassment / Abuse', 'anonymus' => 0, 'created_at' => '2026-09-24 11:31:44']);
        $quiet = $this->ticketFor($user);
        DB::table('ticket_responses')->insert([
            ['ticket_id' => $ticket->id, 'from' => 'admin', 'response' => 'a', 'created_at' => '2026-09-24 11:35:00'],
            ['ticket_id' => $ticket->id, 'from' => 'user', 'response' => 'b', 'created_at' => '2026-09-24 12:00:00'],
        ]);

        $rows = collect($this->getJson('/api/v1/tickets', $this->bearer($user))->assertOk()->json('data'))->keyBy('id');

        $this->assertSame([
            'id' => $ticket->id, 'number' => 'RES-000001', 'topic' => 'Harassment / Abuse', 'title' => 'Title',
            'details' => 'Details', 'details_html' => null, 'status' => 'open', 'from_super_admin' => false, 'anonymous' => true, 'image_url' => null,
            'created_at' => '2026-09-24T17:31:44+06:00', 'last_message_at' => '2026-09-24T18:00:00+06:00',
        ], $rows[$ticket->id]);
        $this->assertNull($rows[$quiet->id]['last_message_at']);
    }

    public function test_list_query_count_does_not_grow_with_rows(): void
    {
        $user = $this->makeUser();
        $headers = $this->bearer($user);
        $count = function () use ($headers) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson('/api/v1/tickets?per_page=50', $headers)->assertOk();

            return count(DB::getQueryLog());
        };

        foreach (range(1, 3) as $i) {
            $this->ticketFor($user);
        }
        $count();
        $small = $count();
        foreach (range(1, 27) as $i) {
            $this->ticketFor($user);
        }
        $this->assertSame($small, $count());
    }

    public function test_show_returns_own_ticket_and_hides_others(): void
    {
        $user = $this->makeUser();
        $other = $this->makeUser();
        $mine = $this->ticketFor($user, ['imageUrl' => 'ticket-abc.jpg']);
        $theirs = $this->ticketFor($other);

        $this->getJson("/api/v1/tickets/{$mine->id}", $this->bearer($user))->assertOk()
            ->assertJsonPath('data.id', $mine->id)
            ->assertJsonPath('data.image_url', rtrim(config('respect.images.url') ?: url('/images'), '/').'/ticket-abc.jpg');

        $this->getJson("/api/v1/tickets/{$theirs->id}", $this->bearer($user))->assertNotFound()->assertJsonPath('code', 'not_found');
        $this->getJson('/api/v1/tickets/99999', $this->bearer($user))->assertNotFound();
        $this->getJson('/api/v1/tickets/abc', $this->bearer($user))->assertNotFound();
    }

    public function test_other_factories_tickets_are_unreachable_by_id_guessing(): void
    {
        $user = $this->makeUser();
        $stranger = $this->makeUser([], $this->makeFactory());
        $ticket = $this->ticketFor($stranger);
        $headers = $this->bearer($user);

        $this->getJson("/api/v1/tickets/{$ticket->id}", $headers)->assertNotFound();
        $this->getJson("/api/v1/tickets/{$ticket->id}/messages", $headers)->assertNotFound();
        $this->postJson("/api/v1/tickets/{$ticket->id}/messages", ['body' => 'hi'], $headers)->assertNotFound();
        $this->assertSame(0, DB::table('ticket_responses')->count());
    }
}
