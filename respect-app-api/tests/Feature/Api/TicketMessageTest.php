<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\Fixtures;
use Tests\TestCase;

class TicketMessageTest extends TestCase
{
    use DatabaseTransactions, Fixtures, TicketFixtures;

    private function addMessages(int $ticketId, int $count, string $from = 'admin'): array
    {
        $ids = [];
        foreach (range(1, $count) as $i) {
            $ids[] = DB::table('ticket_responses')->insertGetId([
                'ticket_id' => $ticketId, 'from' => $from, 'response' => "m{$i}", 'created_at' => '2026-09-24 10:00:00',
            ]);
        }

        return $ids;
    }

    public function test_messages_require_authentication(): void
    {
        $this->getJson('/api/v1/tickets/1/messages')->assertUnauthorized();
        $this->postJson('/api/v1/tickets/1/messages', ['body' => 'x'])->assertUnauthorized();
    }

    public function test_messages_are_oldest_first_with_cursor_pagination(): void
    {
        $user = $this->makeUser();
        $ticket = $this->ticketFor($user);
        $ids = $this->addMessages($ticket->id, 5);
        $this->addMessages($this->ticketFor($user)->id, 2);

        $p1 = $this->getJson("/api/v1/tickets/{$ticket->id}/messages?per_page=2", $this->bearer($user))->assertOk()
            ->assertJsonPath('meta.has_more', true);
        $this->assertSame([$ids[0], $ids[1]], array_column($p1->json('data'), 'id'));

        $p2 = $this->getJson("/api/v1/tickets/{$ticket->id}/messages?per_page=2&cursor=".$p1->json('meta.next_cursor'), $this->bearer($user))->assertOk();
        $p3 = $this->getJson("/api/v1/tickets/{$ticket->id}/messages?per_page=2&cursor=".$p2->json('meta.next_cursor'), $this->bearer($user))->assertOk()
            ->assertJsonPath('meta.has_more', false);
        $this->assertSame([$ids[2], $ids[3]], array_column($p2->json('data'), 'id'));
        $this->assertSame([$ids[4]], array_column($p3->json('data'), 'id'));
    }

    public function test_empty_ticket_has_no_messages(): void
    {
        $user = $this->makeUser();
        $ticket = $this->ticketFor($user);

        $this->getJson("/api/v1/tickets/{$ticket->id}/messages", $this->bearer($user))->assertOk()
            ->assertJsonPath('data', [])->assertJsonPath('meta.has_more', false);
    }

    public function test_after_id_returns_only_newer_messages_in_the_standard_envelope(): void
    {
        $user = $this->makeUser();
        $ticket = $this->ticketFor($user);
        $ids = $this->addMessages($ticket->id, 4);

        $response = $this->getJson("/api/v1/tickets/{$ticket->id}/messages?after_id={$ids[1]}", $this->bearer($user))->assertOk()
            ->assertJsonPath('meta.has_more', false)->assertJsonPath('meta.next_cursor', null);
        $this->assertSame([$ids[2], $ids[3]], array_column($response->json('data'), 'id'));

        $this->getJson("/api/v1/tickets/{$ticket->id}/messages?after_id={$ids[3]}", $this->bearer($user))->assertOk()->assertJsonPath('data', []);
        $this->getJson("/api/v1/tickets/{$ticket->id}/messages?after_id=-1", $this->bearer($user))->assertStatus(422)->assertJsonValidationErrors('after_id');
        $this->getJson("/api/v1/tickets/{$ticket->id}/messages?after_id=abc", $this->bearer($user))->assertStatus(422);
    }

    public function test_after_id_is_capped_at_200_messages(): void
    {
        $user = $this->makeUser();
        $ticket = $this->ticketFor($user);
        $this->addMessages($ticket->id, 205);

        $this->getJson("/api/v1/tickets/{$ticket->id}/messages?after_id=0", $this->bearer($user))->assertOk()
            ->assertJsonCount(200, 'data');
    }

    public function test_message_shape_and_deleted_text_never_leaks(): void
    {
        $factory = $this->makeFactory(['time_zone' => 'Asia/Dhaka']);
        $user = $this->makeUser([], $factory);
        $ticket = $this->ticketFor($user);
        $kept = DB::table('ticket_responses')->insertGetId([
            'ticket_id' => $ticket->id, 'from' => 'user', 'response' => 'hello', 'created_at' => '2026-09-24 11:31:44',
            'edited_at' => '2026-09-24 12:00:00', 'reply_to_id' => null,
        ]);
        $deleted = DB::table('ticket_responses')->insertGetId([
            'ticket_id' => $ticket->id, 'from' => 'admin', 'response' => 'secret admin text', 'created_at' => '2026-09-24 11:40:00',
            'is_deleted' => 1, 'reply_to_id' => $kept,
        ]);

        $data = $this->getJson("/api/v1/tickets/{$ticket->id}/messages", $this->bearer($user))->assertOk()->json('data');

        $this->assertSame([
            'id' => $kept, 'ticket_id' => $ticket->id, 'sender' => 'user', 'body' => 'hello', 'is_deleted' => false,
            'edited_at' => '2026-09-24T18:00:00+06:00', 'reply_to_id' => null, 'created_at' => '2026-09-24T17:31:44+06:00',
        ], $data[0]);
        $this->assertSame('admin', $data[1]['sender']);
        $this->assertNull($data[1]['body']);
        $this->assertTrue($data[1]['is_deleted']);
        $this->assertSame($kept, $data[1]['reply_to_id']);
        $this->assertStringNotContainsString('secret admin text', json_encode($data));
        $this->assertSame($deleted, $data[1]['id']);
    }

    public function test_post_message_creates_a_user_message(): void
    {
        $user = $this->makeUser();
        $ticket = $this->ticketFor($user);

        $this->postJson("/api/v1/tickets/{$ticket->id}/messages", ['body' => "  hello there \n", 'ticket_id' => 999], $this->bearer($user))
            ->assertCreated()
            ->assertJsonPath('data.sender', 'user')->assertJsonPath('data.body', 'hello there')
            ->assertJsonPath('data.ticket_id', $ticket->id)->assertJsonPath('data.is_deleted', false)
            ->assertJsonPath('data.edited_at', null);

        $this->assertDatabaseHas('ticket_responses', ['ticket_id' => $ticket->id, 'from' => 'user', 'response' => 'hello there']);
    }

    public function test_post_message_validation(): void
    {
        $user = $this->makeUser();
        $ticket = $this->ticketFor($user);
        $url = "/api/v1/tickets/{$ticket->id}/messages";

        foreach ([[], ['body' => ''], ['body' => '    '], ['body' => str_repeat('a', 1001)], ['body' => ['x']]] as $bad) {
            $this->postJson($url, $bad, $this->bearer($user))->assertStatus(422)->assertJsonValidationErrors('body');
        }
        $this->postJson($url, ['body' => str_repeat('a', 1000)], $this->bearer($user))->assertCreated();
        $this->assertSame(1, DB::table('ticket_responses')->count());
    }

    public function test_closed_ticket_rejects_replies_but_can_be_read(): void
    {
        $user = $this->makeUser();
        $ticket = $this->ticketFor($user, ['status' => 'closed']);
        $this->addMessages($ticket->id, 1);

        $this->postJson("/api/v1/tickets/{$ticket->id}/messages", ['body' => 'hi'], $this->bearer($user))
            ->assertStatus(409)->assertJsonPath('code', 'ticket_closed');
        $this->assertSame(1, DB::table('ticket_responses')->count());
        $this->getJson("/api/v1/tickets/{$ticket->id}/messages", $this->bearer($user))->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_other_users_ticket_messages_are_404(): void
    {
        $user = $this->makeUser();
        $ticket = $this->ticketFor($this->makeUser());
        $this->addMessages($ticket->id, 2);

        $this->getJson("/api/v1/tickets/{$ticket->id}/messages", $this->bearer($user))->assertNotFound();
        $this->getJson("/api/v1/tickets/{$ticket->id}/messages?after_id=0", $this->bearer($user))->assertNotFound();
        $this->postJson("/api/v1/tickets/{$ticket->id}/messages", ['body' => 'hi'], $this->bearer($user))->assertNotFound();
        $this->assertSame(2, DB::table('ticket_responses')->count());
    }

    public function test_idempotent_message_post_creates_one_row(): void
    {
        $user = $this->makeUser();
        $ticket = $this->ticketFor($user);
        $headers = $this->bearer($user) + ['Idempotency-Key' => 'message-key-001'];

        $first = $this->postJson("/api/v1/tickets/{$ticket->id}/messages", ['body' => 'hi'], $headers)->assertCreated();
        $second = $this->postJson("/api/v1/tickets/{$ticket->id}/messages", ['body' => 'hi'], $headers)->assertCreated()
            ->assertHeader('Idempotency-Replayed', 'true');

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, DB::table('ticket_responses')->count());
    }

    public function test_message_list_query_count_does_not_grow(): void
    {
        $user = $this->makeUser();
        $ticket = $this->ticketFor($user);
        $headers = $this->bearer($user);
        $count = function () use ($ticket, $headers) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson("/api/v1/tickets/{$ticket->id}/messages?per_page=50", $headers)->assertOk();

            return count(DB::getQueryLog());
        };

        $this->addMessages($ticket->id, 3);
        $count();
        $small = $count();
        $this->addMessages($ticket->id, 27);
        $this->assertSame($small, $count());
    }
}
