<?php

namespace Tests\Feature;

use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    public function test_the_roles_page_lists_the_built_in_roles(): void
    {
        $this->actingAs($this->superAdmin)->get('/roles')
            ->assertOk()
            ->assertSee('Super Admin')
            ->assertSee('Factory Admin')
            ->assertSee('Brand')
            ->assertSee('All access');
    }

    public function test_a_custom_role_grants_exactly_its_permissions(): void
    {
        $this->actingAs($this->superAdmin)->post('/roles', [
            'name' => 'Notice editor',
            'description' => 'Publishes notices only',
            'permissions' => ['dashboard.access', 'analytics.view', 'notices.view', 'notices.manage'],
        ])->assertRedirect('/roles')->assertSessionHas('success');

        $role = Role::query()->where('roleName', 'Notice editor')->firstOrFail();
        $this->assertGreaterThan(Role::BRAND, $role->roleId);
        $this->assertFalse((bool) $role->is_system);
        $this->assertSame('notice-editor', $role->slug);

        $editor = $this->makeUser($role->roleId, ['factory_id' => $this->factory->id]);
        $this->actingAs($editor)->get('/notice-management')->assertOk();
        $this->actingAs($editor)->postJson('/notice-list', ['id' => -1, 'title' => 't', 'description' => 'd', 'author' => 'a'])->assertOk();
        $this->actingAs($editor)->get('/tips-management')->assertForbidden();
        $this->actingAs($editor)->get('/show-employee')->assertForbidden();
    }

    public function test_role_names_are_unique(): void
    {
        $this->actingAs($this->superAdmin)->from('/roles/create')
            ->post('/roles', ['name' => 'Factory Admin', 'permissions' => []])
            ->assertRedirect('/roles/create')
            ->assertSessionHasErrors('name');
    }

    public function test_factory_scope_permissions_are_exclusive(): void
    {
        $this->actingAs($this->superAdmin)->from('/roles/create')
            ->post('/roles', ['name' => 'Odd', 'permissions' => ['factories.access-all', 'factories.access-assigned']])
            ->assertSessionHasErrors('permissions');
    }

    public function test_the_super_admin_role_cannot_be_changed_or_deleted(): void
    {
        $this->actingAs($this->superAdmin)->put('/roles/'.Role::SUPER_ADMIN, ['name' => 'Root', 'permissions' => []])->assertForbidden();
        $this->actingAs($this->superAdmin)->delete('/roles/'.Role::SUPER_ADMIN)->assertSessionHas('error');

        $this->assertSame($this->catalogueSize(), Role::query()->findOrFail(Role::SUPER_ADMIN)->permissions()->count());
    }

    public function test_nobody_can_take_role_management_away_from_their_own_role(): void
    {
        $role = Role::query()->findOrFail(Role::FACTORY_ADMIN);
        $role->permissions()->attach(\App\Models\Permission::query()->where('name', 'roles.manage')->value('id'));
        $role->forgetPermissionCache();

        $this->actingAs($this->factoryAdmin->fresh())->from('/roles/2/edit')
            ->put('/roles/2', ['name' => 'Factory Admin', 'permissions' => ['dashboard.access']])
            ->assertSessionHasErrors('permissions');
    }

    public function test_editing_a_built_in_role_changes_what_its_users_can_do(): void
    {
        $permissions = Role::query()->findOrFail(Role::BRAND)->permissionNames();
        $permissions[] = 'notices.manage';

        $this->actingAs($this->superAdmin)->put('/roles/'.Role::BRAND, ['name' => 'Brand', 'permissions' => $permissions])
            ->assertRedirect('/roles');

        $brand = $this->inFactory($this->brand, $this->factory);
        $this->actingAs($brand)->postJson('/notice-list', ['id' => -1, 'title' => 't', 'description' => 'd', 'author' => 'a'])->assertOk();
    }

    public function test_roles_in_use_and_built_in_roles_are_not_deleted(): void
    {
        $this->actingAs($this->superAdmin)->delete('/roles/'.Role::BRAND)->assertSessionHas('error');

        $this->actingAs($this->superAdmin)->post('/roles', ['name' => 'Temp', 'permissions' => ['dashboard.access']]);
        $temp = Role::query()->where('roleName', 'Temp')->firstOrFail();
        $user = $this->makeUser($temp->roleId);

        $this->actingAs($this->superAdmin)->delete("/roles/{$temp->roleId}")->assertSessionHas('error');

        $user->delete();
        $this->actingAs($this->superAdmin)->delete("/roles/{$temp->roleId}")->assertSessionHas('success');
        $this->assertDatabaseMissing('roles', ['roleId' => $temp->roleId]);
    }

    public function test_the_permission_catalogue_resyncs(): void
    {
        $this->artisan('permissions:sync')->assertSuccessful();
        $this->assertSame($this->catalogueSize(), \App\Models\Permission::query()->count());
    }

    /** How many permissions the catalogue (config/permissions.php) defines. */
    private function catalogueSize(): int
    {
        return collect(config('permissions.groups'))->flatten(1)->count();
    }
}
