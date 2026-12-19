<?php

namespace Tests\Feature;

use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Support\BackgroundTaskHelpers;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

class PeopleAndGrievanceTest extends TestCase
{
    use BackgroundTaskHelpers, DashboardFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
        $this->useTaskDisk();
    }

    public function test_a_factory_admin_adds_an_employee_to_their_factory(): void
    {
        $this->actingAs($this->factoryAdmin)->postJson("/store-employee/{$this->factory->id}", [
            'id' => -1, 'name' => 'Rina', 'email' => 'rina@test.test', 'department' => 'Production', 'gender' => 'female',
        ])->assertOk();

        $rina = DB::table('users')->where('email', 'rina@test.test')->first();
        $this->assertSame(Role::EMPLOYEE, (int) $rina->roleId);
        $this->assertSame($this->factory->id, (int) $rina->factory_id);

        $this->actingAs($this->factoryAdmin)->postJson("/store-employee/{$this->otherFactory->id}", [
            'id' => -1, 'name' => 'X', 'email' => 'x@test.test',
        ])->assertForbidden();
    }

    public function test_the_employee_list_is_scoped_to_the_factory(): void
    {
        $this->makeUser(Role::EMPLOYEE, ['factory_id' => $this->otherFactory->id]);

        $this->actingAs($this->factoryAdmin)->getJson("/show-all-employee/{$this->factory->id}?".http_build_query($this->dataTable()))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 2); // the employee and the admin

        $this->actingAs($this->factoryAdmin)->getJson("/show-all-employee/{$this->otherFactory->id}?".http_build_query($this->dataTable()))
            ->assertForbidden();
    }

    public function test_passwords_can_only_be_reset_for_members_of_an_accessible_factory(): void
    {
        $this->actingAs($this->factoryAdmin)->post('/change-employee-password', ['id' => $this->employee->id, 'password' => 'NewPass1'])
            ->assertRedirect();
        $this->assertTrue(Hash::check('NewPass1', $this->employee->fresh()->password));

        $outsider = $this->makeUser(Role::EMPLOYEE, ['factory_id' => $this->otherFactory->id]);
        $this->actingAs($this->factoryAdmin)->post('/change-employee-password', ['id' => $outsider->id, 'password' => 'Hacked1'])
            ->assertNotFound();
        $this->actingAs($this->factoryAdmin)->post('/change-employee-password', ['id' => $this->superAdmin->id, 'password' => 'Hacked1'])
            ->assertNotFound();
        $this->assertTrue(Hash::check('Secret@123', $this->superAdmin->fresh()->password));
    }

    public function test_users_of_other_factories_cannot_be_deleted(): void
    {
        $outsider = $this->makeUser(Role::EMPLOYEE, ['factory_id' => $this->otherFactory->id]);

        $this->actingAs($this->factoryAdmin)->deleteJson("/user-list/{$outsider->id}")->assertNotFound();
        $this->actingAs($this->factoryAdmin)->deleteJson("/user-list/{$this->superAdmin->id}")->assertNotFound();
        $this->assertDatabaseHas('users', ['id' => $outsider->id]);

        $this->actingAs($this->factoryAdmin)->deleteJson("/user-list/{$this->employee->id}")->assertSuccessful();
        $this->assertDatabaseMissing('users', ['id' => $this->employee->id]);
    }

    public function test_factory_admins_are_created_with_the_factory_admin_role(): void
    {
        $this->actingAs($this->factoryAdmin)->postJson("/store-admin/{$this->factory->id}", [
            'id' => -1, 'name' => 'Second admin', 'email' => 'second@test.test',
        ])->assertOk();
        $this->assertSame(Role::FACTORY_ADMIN, (int) DB::table('users')->where('email', 'second@test.test')->value('roleId'));

        // Only users who manage roles may pick another role, and never a platform role.
        $this->actingAs($this->factoryAdmin)->postJson("/store-admin/{$this->factory->id}", [
            'id' => -1, 'name' => 'Climber', 'email' => 'climber@test.test', 'role' => Role::SUPER_ADMIN,
        ])->assertUnprocessable();
    }

    private function ticket(int $factoryId, string $status = 'open'): int
    {
        return $this->insertRow('tickets', [
            'topic' => 'Safety', 'title' => 'Blocked exit', 'details' => 'The exit is blocked',
            'factory_id' => $factoryId, 'status' => $status, 'user_id' => $this->employee->id, 'anonymus' => 0,
            'ticket_number' => 'T1',
        ]);
    }

    public function test_an_admin_answers_and_closes_a_grievance(): void
    {
        $ticket = $this->ticket($this->factory->id);
        $this->actingAs($this->factoryAdmin);

        $this->get('/app/chat/'.Crypt::encryptString($ticket))->assertOk()->assertSee('Blocked exit');

        $this->postJson('/app/chat/store-chat', ['ticket_id' => $ticket, 'message' => 'We are on it'])->assertOk();
        $this->assertDatabaseHas('ticket_responses', ['ticket_id' => $ticket, 'response' => 'We are on it']);

        $this->postJson('/app/chat/close-ticket', ['ticket_id' => $ticket])->assertOk()->assertJson(['success' => true]);
        $this->postJson('/app/chat/close-ticket', ['ticket_id' => $ticket])->assertOk();
        $this->assertSame('closed', DB::table('tickets')->where('id', $ticket)->value('status'));
    }

    public function test_the_conversation_is_polled_for_new_edited_and_deleted_messages(): void
    {
        $ticket = $this->ticket($this->factory->id);
        $url = '/app/chat/'.Crypt::encryptString($ticket).'/messages';
        $this->actingAs($this->factoryAdmin);

        $first = DB::table('ticket_responses')->insertGetId([
            'from' => 'user', 'response' => 'Please help', 'ticket_id' => $ticket, 'created_at' => now()->subMinutes(5), 'updated_at' => now()->subMinutes(5),
        ]);

        // Nothing is newer than the page: an answer with no messages, the status and a time to ask from next.
        $quiet = $this->getJson($url.'?'.http_build_query(['after' => $first, 'since' => now()->toIso8601String()]))->assertOk();
        $quiet->assertJsonPath('messages', [])->assertJsonPath('status', 'open')->assertJsonPath('more', false);
        $this->assertNotEmpty($quiet->json('server_time'));

        // A message that arrives from the app shows up, rendered like the page renders it.
        $second = DB::table('ticket_responses')->insertGetId([
            'from' => 'user', 'response' => 'Any news?', 'ticket_id' => $ticket, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $news = $this->getJson($url.'?'.http_build_query(['after' => $first, 'since' => $quiet->json('server_time')]))->assertOk();
        $this->assertSame([$second], collect($news->json('messages'))->pluck('id')->all());
        $this->assertStringContainsString('Any news?', $news->json('messages.0.html'));
        $this->assertStringContainsString('id="msg-'.$second.'"', $news->json('messages.0.html'));

        // An edit or a delete of an older message comes back too, even though its id is not new.
        DB::table('ticket_responses')->where('id', $first)->update(['response' => 'Please help us', 'updated_at' => now()->addSecond()]);
        $edited = $this->getJson($url.'?'.http_build_query(['after' => $second, 'since' => now()->subSeconds(5)->toIso8601String()]))->assertOk();
        $this->assertStringContainsString('Please help us', $edited->json('messages.0.html'));

        // Closing is reported, and a bad ticket or a ticket of another factory is not reachable.
        DB::table('tickets')->where('id', $ticket)->update(['status' => 'closed']);
        $this->getJson($url)->assertOk()->assertJsonPath('status', 'closed');
        $this->getJson('/app/chat/garbage/messages')->assertNotFound();
        $foreign = $this->ticket($this->otherFactory->id);
        $this->getJson('/app/chat/'.Crypt::encryptString($foreign).'/messages')->assertNotFound();
        $this->getJson($url.'?after=abc')->assertUnprocessable();
    }

    public function test_every_change_to_a_conversation_tells_the_workers_app(): void
    {
        $events = [];
        $this->push->shouldReceive('pushChat')->andReturnUsing(function (string $screen, object $ticket, string $event = 'reply') use (&$events) {
            $events[] = [$screen, $ticket->user_id, $event];
        });
        $ticket = $this->ticket($this->factory->id);
        $this->actingAs($this->factoryAdmin);
        $badge = fn () => (int) DB::table('notification_counts')->where('user_id', $this->employee->id)->value('ticket_count');
        $kinds = function () use (&$events) {
            return array_column($events, 2);
        };

        // A reply: a notification, and one more unread grievance badge for the worker.
        $this->postJson('/app/chat/store-chat', ['ticket_id' => $ticket, 'message' => 'We are on it'])->assertOk();
        $this->assertSame(['reply'], $kinds());
        $this->assertSame(['ViewTicketScreen', $this->employee->id], [$events[0][0], (int) $events[0][1]]);
        $this->assertSame(1, $badge());

        $id = DB::table('ticket_responses')->where('ticket_id', $ticket)->where('response', 'We are on it')->value('id');

        // An edit and a deletion are silent pushes (no badge): they only make an open app reload the chat.
        $this->postJson('/app/chat/update-chat', ['message_id' => $id, 'message' => 'We are on it now'])->assertOk();
        $this->postJson('/app/chat/delete-chat', ['message_id' => $id])->assertOk();
        $this->assertSame(['reply', 'edited', 'deleted'], $kinds());
        $this->assertSame(1, $badge());

        // Closing: a notification and a badge, once (closing again changes nothing).
        $this->postJson('/app/chat/close-ticket', ['ticket_id' => $ticket])->assertOk();
        $this->postJson('/app/chat/close-ticket', ['ticket_id' => $ticket])->assertOk();
        $this->assertSame(['reply', 'edited', 'deleted', 'closed'], $kinds());
        $this->assertSame(2, $badge());
    }

    public function test_grievances_of_other_factories_are_out_of_reach(): void
    {
        $foreign = $this->ticket($this->otherFactory->id);
        $this->actingAs($this->factoryAdmin);

        $this->get('/app/chat/'.Crypt::encryptString($foreign))->assertNotFound();
        $this->get('/app/chat/garbage')->assertNotFound();
        $this->postJson('/app/chat/store-chat', ['ticket_id' => $foreign, 'message' => 'x'])->assertNotFound();
        $this->deleteJson("/ticket-list/{$foreign}")->assertNotFound();
    }

    public function test_the_grievance_list_and_export_work(): void
    {
        $this->ticket($this->factory->id);
        $this->actingAs($this->factoryAdmin);

        $this->getJson('/ticket-list?'.http_build_query($this->dataTable()))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1);

        $this->assertSame(1, count(array_slice($this->download('/export-grievances')->toArray(), 2)));
    }

    public function test_the_employee_export_downloads(): void
    {
        $this->actingAs($this->factoryAdmin);
        $this->assertGreaterThan(2, count($this->download('/export-users')->toArray()));
        $this->get('/download-user-excel')->assertOk();
    }

    public function test_the_dashboard_home_shows_the_factory_figures(): void
    {
        $this->actingAs($this->factoryAdmin)->get('/dashboard/analytics')
            ->assertOk()
            ->assertSee('Here is how Demo Garments Ltd is doing')
            ->assertSee('Demo Garments Ltd');

        $this->actingAs($this->factoryAdmin)->getJson('/get-graph-data')
            ->assertOk()
            ->assertJsonStructure(['male', 'female', 'user_count', 'notice_seen', 'ticket_count']);
    }

    public function test_the_profile_pages_work(): void
    {
        $this->actingAs($this->factoryAdmin);

        $this->get('/pages/account-settings-account')->assertOk();
        $this->get('/pages/account-settings-security')->assertOk();

        $this->postJson('/edit-profile', ['fullName' => 'Renamed Admin', 'gender' => 'other'])->assertOk();
        $this->assertSame('Renamed Admin', $this->factoryAdmin->fresh()->name);

        $this->postJson('/change-profile-password', ['currentPassword' => 'wrong', 'newPassword' => 'Another@123', 'confirmPassword' => 'Another@123'])
            ->assertExactJson([0]);
        $this->postJson('/change-profile-password', ['currentPassword' => 'Secret@123', 'newPassword' => 'Another@123', 'confirmPassword' => 'Another@123'])
            ->assertExactJson([1]);
        $this->assertTrue(Hash::check('Another@123', $this->factoryAdmin->fresh()->password));
    }

    private function turnTicketAccessOff(): void
    {
        DB::table('factorys')->where('id', $this->factory->id)->update(['ticketAccess' => '0']);
    }

    public function test_turning_ticket_access_off_hides_and_blocks_grievances_for_the_factory_users(): void
    {
        $ticket = $this->ticket($this->factory->id);
        $this->turnTicketAccessOff();
        $this->actingAs($this->factoryAdmin);

        // No menu item, no dashboard card.
        $this->get('/dashboard/analytics')->assertOk()->assertDontSee('ticket-management')->assertDontSee('chart-trend');
        $this->getJson('/get-graph-data')->assertOk()->assertJsonPath('ticket_count', 0);

        // Every page and action is refused.
        $this->get('/ticket-management')->assertForbidden();
        $this->get('/ticket-list')->assertForbidden();
        $this->get('/ticket-list/'.$ticket.'/edit')->assertForbidden();
        $this->get('/export-grievances')->assertForbidden();
        $this->get('/app/chat/'.Crypt::encryptString($ticket))->assertForbidden();
        $this->getJson('/app/chat/'.Crypt::encryptString($ticket).'/messages')->assertForbidden();
        $this->postJson('/app/chat/store-chat', ['ticket_id' => $ticket, 'message' => 'x'])->assertForbidden();
        $this->postJson('/app/chat/close-ticket', ['ticket_id' => $ticket])->assertForbidden();
        $this->deleteJson('/ticket-list/'.$ticket)->assertForbidden();
        $this->assertSame('open', DB::table('tickets')->where('id', $ticket)->value('status'));
    }

    public function test_a_brand_working_in_a_factory_with_ticket_access_off_is_blocked_too(): void
    {
        $this->turnTicketAccessOff();
        $this->brand->forceFill(['factory_id' => $this->factory->id, 'is_choosing_factory' => false])->save();

        $this->actingAs($this->brand->fresh())->get('/ticket-management')->assertForbidden();
    }

    public function test_the_super_admin_still_sees_grievances_everywhere(): void
    {
        $ticket = $this->ticket($this->factory->id);
        $this->turnTicketAccessOff();

        // Platform view and inside the factory that turned access off.
        foreach ([0, $this->factory->id] as $factoryId) {
            $this->superAdmin->forceFill(['factory_id' => $factoryId, 'is_choosing_factory' => false])->save();
            $this->actingAs($this->superAdmin->fresh());

            $this->get('/dashboard/analytics')->assertOk()->assertSee('ticket-management');
            $this->get('/ticket-management')->assertOk();
            $this->get('/ticket-list')->assertOk();
            $this->get('/app/chat/'.Crypt::encryptString($ticket))->assertOk()->assertSee('Blocked exit');
        }
    }

    public function test_other_factories_keep_their_grievances_when_one_turns_access_off(): void
    {
        $this->turnTicketAccessOff();
        $other = $this->makeUser(2, ['factory_id' => $this->otherFactory->id, 'email' => 'other-admin@test.test']);

        $this->actingAs($other)->get('/ticket-management')->assertOk();
    }
}
