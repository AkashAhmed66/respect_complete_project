<?php

namespace Tests\Feature;

use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

/** Custom roles on the admin and employee forms: who sees which role, and who may give it. */
class FactoryMemberRolesTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    private Role $supervisor;

    private Role $seniorWorker;

    private Role $auditor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();

        // A dashboard role within a factory admin's own permissions, an app-only role,
        // and a dashboard role granting something factory admins do not hold.
        $this->supervisor = $this->role('Line Supervisor', ['dashboard.access', 'employees.view', 'grievances.view']);
        $this->seniorWorker = $this->role('Senior Worker', []);
        $this->auditor = $this->role('Auditor', ['dashboard.access', 'factories.view', 'users.view-all']);
    }

    private function role(string $name, array $permissions): Role
    {
        $this->actingAs($this->superAdmin)->post('/roles', ['name' => $name, 'permissions' => $permissions])->assertRedirect('/roles');

        return Role::query()->where('roleName', $name)->firstOrFail();
    }

    private function roleOf(string $email): int
    {
        return (int) DB::table('users')->where('email', $email)->value('roleId');
    }

    public function test_new_roles_are_offered_on_the_admin_and_employee_forms(): void
    {
        $admins = $this->actingAs($this->superAdmin)->get("/show-admins/{$this->factory->id}")->assertOk();
        $admins->assertViewHas('roles', fn ($roles) => $roles->pluck('roleId')->sort()->values()->all()
            === [Role::FACTORY_ADMIN, $this->supervisor->roleId, $this->auditor->roleId]);

        $employees = $this->actingAs($this->inFactory($this->superAdmin, $this->factory))->get('/show-employee')->assertOk();
        $employees->assertViewHas('roles', fn ($roles) => $roles->pluck('roleId')->all() === [Role::EMPLOYEE, $this->seniorWorker->roleId]);
        $employees->assertSee('Senior Worker');
    }

    public function test_admins_and_employees_are_saved_with_the_chosen_role(): void
    {
        $this->actingAs($this->factoryAdmin)->postJson("/store-admin/{$this->factory->id}", [
            'id' => -1, 'name' => 'Sup', 'email' => 'sup@test.test', 'role' => $this->supervisor->roleId,
        ])->assertOk();
        $this->assertSame($this->supervisor->roleId, $this->roleOf('sup@test.test'));

        $this->actingAs($this->factoryAdmin)->postJson("/store-employee/{$this->factory->id}", [
            'id' => -1, 'name' => 'Old hand', 'email' => 'old@test.test', 'role' => $this->seniorWorker->roleId,
        ])->assertOk();
        $this->assertSame($this->seniorWorker->roleId, $this->roleOf('old@test.test'));

        // Without a choice the built-in roles still apply.
        $this->actingAs($this->factoryAdmin)->postJson("/store-employee/{$this->factory->id}", [
            'id' => -1, 'name' => 'New', 'email' => 'new@test.test',
        ])->assertOk();
        $this->assertSame(Role::EMPLOYEE, $this->roleOf('new@test.test'));

        // Editing changes the role; saving without one keeps it.
        $this->actingAs($this->factoryAdmin)->postJson("/store-employee/{$this->factory->id}", [
            'id' => $this->employee->id, 'name' => 'Worker', 'email' => $this->employee->email, 'role' => $this->seniorWorker->roleId,
        ])->assertOk();
        $this->assertSame($this->seniorWorker->roleId, (int) $this->employee->fresh()->roleId);
        $this->actingAs($this->factoryAdmin)->postJson("/store-employee/{$this->factory->id}", [
            'id' => $this->employee->id, 'name' => 'Worker', 'email' => $this->employee->email,
        ])->assertOk();
        $this->assertSame($this->seniorWorker->roleId, (int) $this->employee->fresh()->roleId);
    }

    public function test_each_form_only_takes_its_own_kind_of_role(): void
    {
        $this->actingAs($this->superAdmin)->postJson("/store-employee/{$this->factory->id}", [
            'id' => -1, 'name' => 'X', 'email' => 'x@test.test', 'role' => $this->supervisor->roleId,
        ])->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->actingAs($this->superAdmin)->postJson("/store-admin/{$this->factory->id}", [
            'id' => -1, 'name' => 'Y', 'email' => 'y@test.test', 'role' => $this->seniorWorker->roleId,
        ])->assertUnprocessable()->assertJsonValidationErrors('role');

        // Roles that work across factories are never given here, not even by a super admin.
        foreach ([Role::SUPER_ADMIN, Role::BRAND] as $platformRole) {
            $this->actingAs($this->superAdmin)->postJson("/store-admin/{$this->factory->id}", [
                'id' => -1, 'name' => 'Z', 'email' => 'z@test.test', 'role' => $platformRole,
            ])->assertUnprocessable()->assertJsonValidationErrors('role');
        }
    }

    public function test_a_factory_admin_only_gives_roles_within_their_own_permissions(): void
    {
        $this->actingAs($this->factoryAdmin)->get("/show-admins/{$this->factory->id}")
            ->assertViewHas('roles', fn ($roles) => ! $roles->contains('roleId', $this->auditor->roleId)
                && $roles->contains('roleId', $this->supervisor->roleId));

        $this->actingAs($this->factoryAdmin)->postJson("/store-admin/{$this->factory->id}", [
            'id' => -1, 'name' => 'Climber', 'email' => 'climber@test.test', 'role' => $this->auditor->roleId,
        ])->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'climber@test.test']);

        // Someone whose role reaches further cannot be moved to another role either.
        $auditor = $this->makeUser($this->auditor->roleId, ['factory_id' => $this->factory->id]);
        $this->actingAs($this->factoryAdmin)->postJson("/store-admin/{$this->factory->id}", [
            'id' => $auditor->id, 'name' => 'Auditor', 'email' => $auditor->email, 'role' => $this->supervisor->roleId,
        ])->assertUnprocessable()->assertJsonPath('errors.role.0', 'You cannot change the role of this person.');
        $this->assertSame($this->auditor->roleId, (int) $auditor->fresh()->roleId);

        // A role whose default would give more than the signed-in user holds is refused too.
        $supervisor = $this->makeUser($this->supervisor->roleId, ['factory_id' => $this->factory->id]);
        DB::table('permission_role')->insert([
            'role_id' => $this->supervisor->roleId,
            'permission_id' => DB::table('permissions')->where('name', 'admins.manage')->value('id'),
        ]);
        $this->actingAs($supervisor->fresh())->postJson("/store-admin/{$this->factory->id}", [
            'id' => -1, 'name' => 'Boss', 'email' => 'boss@test.test',
        ])->assertUnprocessable()->assertJsonPath('errors.role.0', 'You cannot give this role.');
    }

    public function test_nobody_changes_their_own_role(): void
    {
        $this->actingAs($this->factoryAdmin)->postJson("/store-admin/{$this->factory->id}", [
            'id' => $this->factoryAdmin->id, 'name' => 'Me', 'email' => $this->factoryAdmin->email, 'role' => $this->supervisor->roleId,
        ])->assertUnprocessable()->assertJsonPath('errors.role.0', 'You cannot change your own role.');
        $this->assertSame(Role::FACTORY_ADMIN, (int) $this->factoryAdmin->fresh()->roleId);

        // Saving their own details with the same role is fine.
        $this->actingAs($this->factoryAdmin)->postJson("/store-admin/{$this->factory->id}", [
            'id' => $this->factoryAdmin->id, 'name' => 'Me', 'email' => $this->factoryAdmin->email, 'role' => Role::FACTORY_ADMIN,
        ])->assertOk();
    }

    public function test_the_lists_name_each_persons_role(): void
    {
        $this->makeUser($this->seniorWorker->roleId, ['factory_id' => $this->factory->id, 'email' => 'senior@test.test']);

        $rows = collect($this->actingAs($this->factoryAdmin)->getJson("/show-all-employee/{$this->factory->id}?".http_build_query($this->dataTable(['length' => 50])))
            ->assertOk()->json('data'))->keyBy('email');

        $this->assertSame('Senior Worker', $rows['senior@test.test']['role_name']);
        $this->assertSame('Employee', $rows[$this->employee->email]['role_name']);
    }
}
