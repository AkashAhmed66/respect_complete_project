<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    public function test_the_login_page_renders(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Sign in')
            ->assertSee('name="remember"', false);
    }

    public function test_a_factory_admin_signs_in(): void
    {
        $this->post('/login', ['email' => 'admin@test.test', 'password' => 'Secret@123'])
            ->assertRedirect(route('dashboard-analytics'));

        $this->assertAuthenticatedAs($this->factoryAdmin);
    }

    public function test_a_wrong_password_is_refused(): void
    {
        $this->from('/login')->post('/login', ['email' => 'admin@test.test', 'password' => 'nope'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_employees_cannot_sign_in_to_the_dashboard(): void
    {
        $this->post('/login', ['email' => 'worker@test.test', 'password' => 'Secret@123'])
            ->assertRedirect('/login')
            ->assertSessionHas('employee');

        $this->assertGuest();
    }

    public function test_admins_of_a_suspended_factory_cannot_sign_in(): void
    {
        $this->factory->forceFill(['suspand' => 1])->save();

        $this->post('/login', ['email' => 'admin@test.test', 'password' => 'Secret@123'])
            ->assertRedirect('/login')
            ->assertSessionHas('suspand');

        $this->assertGuest();
    }

    public function test_users_who_switch_factories_still_sign_in_when_one_is_suspended(): void
    {
        $this->factory->forceFill(['suspand' => 1])->save();

        $this->post('/login', ['email' => 'brand@test.test', 'password' => 'Secret@123'])
            ->assertRedirect(route('dashboard-analytics'));

        $this->assertAuthenticatedAs($this->brand);
    }

    public function test_self_registration_is_closed(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['name' => 'x', 'email' => 'x@x.test', 'password' => 'Secret@123'])->assertNotFound();
    }

    public function test_a_signed_in_employee_is_logged_out_of_the_dashboard(): void
    {
        $this->actingAs($this->employee)->get('/dashboard/analytics')
            ->assertRedirect('/login')
            ->assertSessionHas('employee');

        $this->assertGuest();
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/notice-management')->assertRedirect('/login');
        $this->getJson('/notice-list')->assertUnauthorized();
    }
}
