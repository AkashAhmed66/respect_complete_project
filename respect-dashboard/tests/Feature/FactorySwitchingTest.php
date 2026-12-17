<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

class FactorySwitchingTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    public function test_a_brand_without_a_factory_is_sent_to_the_chooser_and_sees_only_its_assigned_factories(): void
    {
        $this->actingAs($this->brand)->get('/dashboard/analytics')->assertRedirect(route('choose-factory'));

        $this->actingAs($this->brand)->get('/choose-factory')
            ->assertOk()
            ->assertSee('Choose a factory')
            ->assertSee('Demo Garments Ltd')
            ->assertDontSee('Other Textiles Ltd')
            ->assertDontSee('Platform overview')
            ->assertDontSee('Back to dashboard');
    }

    public function test_a_brand_enters_an_assigned_factory(): void
    {
        $this->actingAs($this->brand)
            ->get(route('brand.setFactoryId', Crypt::encryptString($this->factory->id)))
            ->assertRedirect(route('dashboard-analytics'));

        $this->assertSame($this->factory->id, (int) $this->brand->fresh()->factory_id);
        $this->assertFalse($this->brand->fresh()->is_choosing_factory);

        $this->actingAs($this->brand->fresh())->get('/dashboard/analytics')
            ->assertOk()
            ->assertSee('Demo Garments Ltd')
            ->assertDontSee('Choose a factory');
    }

    public function test_a_brand_cannot_enter_a_factory_it_is_not_assigned_to(): void
    {
        $this->actingAs($this->brand)
            ->get(route('brand.setFactoryId', Crypt::encryptString($this->otherFactory->id)))
            ->assertForbidden();
    }

    public function test_a_tampered_factory_link_is_not_found(): void
    {
        $this->actingAs($this->brand)->get('/brand-factory/not-encrypted')->assertNotFound();
    }

    public function test_a_super_admin_sees_every_factory_and_the_platform_view(): void
    {
        $this->actingAs($this->superAdmin)->get('/choose-factory')
            ->assertOk()
            ->assertSee('Platform overview')
            ->assertSee('Demo Garments Ltd')
            ->assertSee('Other Textiles Ltd');

        $this->actingAs($this->superAdmin)->get('/super-admin')->assertRedirect(route('dashboard-analytics'));
        $this->assertSame(0, (int) $this->superAdmin->fresh()->factory_id);
    }

    public function test_factory_admins_cannot_switch_factories(): void
    {
        $this->actingAs($this->factoryAdmin)->get('/choose-factory')->assertForbidden();
        $this->actingAs($this->factoryAdmin)
            ->get(route('brand.setFactoryId', Crypt::encryptString($this->otherFactory->id)))
            ->assertForbidden();
        $this->actingAs($this->factoryAdmin)->get('/super-admin')->assertForbidden();
    }

    public function test_brands_cannot_open_the_platform_view(): void
    {
        $this->actingAs($this->brand)->get('/super-admin')->assertForbidden();
    }

    public function test_the_root_address_goes_to_the_dashboard_or_the_sign_in_page(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->actingAs($this->superAdmin)->get('/')->assertRedirect(route('dashboard-analytics'));
    }

    public function test_opening_the_chooser_without_picking_changes_nothing(): void
    {
        $this->actingAs($this->superAdmin)->get('/brand-factory/'.Crypt::encryptString($this->factory->id));

        $this->actingAs($this->superAdmin->fresh())->get('/choose-factory')
            ->assertOk()
            ->assertSee('Back to super admin');
        $this->assertSame($this->factory->id, (int) $this->superAdmin->fresh()->factory_id);

        // The dashboard (sidebar Dashboard, logo) still opens the factory the user was in.
        $this->actingAs($this->superAdmin->fresh())->get('/dashboard/analytics')
            ->assertOk()
            ->assertSee('Demo Garments Ltd')
            ->assertDontSee('Choose a factory');
    }

    public function test_a_brand_inside_a_factory_can_open_the_chooser_and_go_back(): void
    {
        $this->actingAs($this->brand)->get('/brand-factory/'.Crypt::encryptString($this->factory->id));

        $this->actingAs($this->brand->fresh())->get('/choose-factory')
            ->assertOk()
            ->assertSee('Back to dashboard')
            ->assertSee(route('dashboard-analytics'));
        $this->actingAs($this->brand->fresh())->get('/dashboard/analytics')->assertOk()->assertDontSee('Choose a factory');
    }

    public function test_a_super_admin_inside_a_factory_can_go_back_to_the_super_admin_view(): void
    {
        $this->actingAs($this->superAdmin)->get('/brand-factory/'.Crypt::encryptString($this->factory->id));

        $this->actingAs($this->superAdmin->fresh())->get('/dashboard/analytics')
            ->assertOk()
            ->assertSee('Back to super admin')
            ->assertSee(route('super.admin'));

        $this->actingAs($this->factoryAdmin)->get('/dashboard/analytics')->assertDontSee('Back to super admin');
    }

    public function test_the_chooser_and_the_tutorial_use_the_standard_layout_without_a_factories_menu_item(): void
    {
        $this->actingAs($this->superAdmin)->get('/choose-factory')
            ->assertOk()
            ->assertSee('layout-menu', false)
            ->assertSee('layout-navbar', false)
            ->assertSee('Choose a factory')
            ->assertDontSee('ri-list-check', false);

        $this->actingAs($this->superAdmin)->get('/tutorial')
            ->assertOk()
            ->assertSee('layout-menu', false)
            ->assertSee('Tutorial')
            ->assertDontSee('href="'.url('tutorial').'" class="menu-link" target="_blank"', false);
    }

    public function test_the_tutorial_is_public_with_its_own_branded_page_for_visitors(): void
    {
        $this->get('/tutorial')
            ->assertOk()
            ->assertSee('How to use the Respect admin portal')
            ->assertSee(route('login'))
            ->assertDontSee('layout-menu', false);
    }

    public function test_a_brand_choosing_a_factory_sees_no_factory_scoped_menu_items(): void
    {
        $this->actingAs($this->brand)->get('/choose-factory')
            ->assertOk()
            ->assertSee('Choose a factory')
            ->assertDontSee('notice-management', false)
            ->assertDontSee('ticket-management', false);
    }
}
