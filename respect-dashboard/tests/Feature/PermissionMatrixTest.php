<?php

namespace Tests\Feature;

use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

/** What each built-in role can open and change, checked through real routes. */
class PermissionMatrixTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    public function test_brands_can_view_but_not_change_anything(): void
    {
        $brand = $this->inFactory($this->brand, $this->factory);
        $this->actingAs($brand);

        foreach (['/notice-management', '/tips-management', '/training-management', '/survey-management', '/happiness-management', '/ticket-management', '/show-employee', '/departments-management', '/qr-code'] as $page) {
            $this->get($page)->assertOk();
        }
        $this->getJson('/notice-list?'.http_build_query($this->dataTable()))->assertOk();

        $this->postJson('/notice-list', ['id' => -1, 'title' => 'x', 'description' => 'y', 'author' => 'z'])->assertForbidden();
        $this->postJson('/department-list', ['id' => -1, 'name' => 'x'])->assertForbidden();
        $this->postJson('/ticket-list', ['id' => -1])->assertForbidden();
        $this->postJson('/app/chat/store-chat', ['ticket_id' => 1, 'message' => 'hi'])->assertForbidden();
        $this->deleteJson('/notice-list/1')->assertForbidden();
        $this->get('/factory-management')->assertForbidden();
        $this->get('/brand-management')->assertForbidden();
        $this->get('/roles')->assertForbidden();
    }

    public function test_factory_admins_manage_their_factory_but_not_the_platform(): void
    {
        $this->actingAs($this->factoryAdmin);

        foreach (['/notice-management', '/show-employee', '/departments-management', '/ticket-management', '/show-admins/'.$this->factory->id] as $page) {
            $this->get($page)->assertOk();
        }

        $this->get('/factory-management')->assertForbidden();
        $this->get('/brand-management')->assertForbidden();
        $this->get('/laravel/user-management')->assertForbidden();
        $this->get('/roles')->assertForbidden();
    }

    public function test_super_admins_open_the_platform_pages(): void
    {
        $this->actingAs($this->superAdmin);

        foreach (['/factory-management', '/brand-management', '/laravel/user-management', '/roles', '/roles/create', '/roles/2/edit'] as $page) {
            $this->get($page)->assertOk();
        }
    }

    public function test_the_menu_follows_the_permissions(): void
    {
        $this->actingAs($this->superAdmin)->get('/dashboard/analytics')
            ->assertSee('Roles &amp; Permissions', false)
            ->assertSee(route('factory-management'));

        $brand = $this->inFactory($this->brand, $this->factory);
        $this->actingAs($brand)->get('/dashboard/analytics')
            ->assertDontSee('Roles &amp; Permissions', false)
            ->assertDontSee(route('brand-management'))
            ->assertSee(route('notice-management'));
    }

    public function test_permission_changes_apply_without_code_changes(): void
    {
        $this->actingAs($this->factoryAdmin)->get('/notice-management')->assertOk();

        $role = Role::query()->findOrFail(Role::FACTORY_ADMIN);
        $role->permissions()->detach($role->permissions()->where('name', 'notices.view')->pluck('id'));

        $this->actingAs($this->factoryAdmin->fresh())->get('/notice-management')->assertForbidden();
    }
}
