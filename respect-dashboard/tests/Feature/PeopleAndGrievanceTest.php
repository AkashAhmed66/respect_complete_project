<?php

namespace Tests\Feature;

use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

class PeopleAndGrievanceTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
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

        $this->get('/export-grievances')->assertOk()->assertDownload();
    }

    public function test_the_employee_export_downloads(): void
    {
        $this->actingAs($this->factoryAdmin)->get('/export-users')->assertOk()->assertDownload();
        $this->actingAs($this->factoryAdmin)->get('/download-user-excel')->assertOk();
    }

    public function test_the_dashboard_home_shows_the_factory_figures(): void
    {
        $this->actingAs($this->factoryAdmin)->get('/dashboard/analytics')
            ->assertOk()
            ->assertSee('Welcome back')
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
}
