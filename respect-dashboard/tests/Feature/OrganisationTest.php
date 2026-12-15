<?php

namespace Tests\Feature;

use App\Mail\DeleteFactoryMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

/** Factories, brands, departments and sections. */
class OrganisationTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    /** Asks for a deletion code and returns it from the mail that was sent. */
    private function deletionCode(string $type, int $id): string
    {
        Mail::fake();
        $this->actingAs($this->superAdmin)->postJson('/confirm-delete', ['type' => $type, 'id' => $id])
            ->assertOk()
            ->assertJson(['sent' => true, 'email' => 'super@test.test']);

        $code = null;
        Mail::assertSent(DeleteFactoryMail::class, function (DeleteFactoryMail $mail) use (&$code) {
            $code = substr($mail->details['body'], -4);

            return $mail->hasTo('super@test.test');
        });

        return $code;
    }

    public function test_a_super_admin_creates_and_edits_a_factory(): void
    {
        $payload = ['id' => -1, 'name' => 'New Mill', 'location' => 'Gazipur', 'workerNumbers' => 120, 'time_zone' => 'Asia/Dhaka', 'ticketAccess' => '1'];
        $this->actingAs($this->superAdmin)->postJson('/factory-list', $payload)->assertExactJson(['Created']);

        $id = DB::table('factorys')->where('name', 'New Mill')->value('id');
        $this->actingAs($this->superAdmin)->postJson('/factory-list', ['id' => $id, 'name' => 'New Mill 2'] + $payload)->assertExactJson(['Updated']);
        $this->assertDatabaseHas('factorys', ['id' => $id, 'name' => 'New Mill 2', 'number_of_workers' => 120]);

        $this->actingAs($this->superAdmin)->postJson('/factory-list', ['time_zone' => 'Mars/Base'] + $payload)
            ->assertJsonValidationErrors('time_zone');
    }

    public function test_deleting_a_factory_needs_the_emailed_code(): void
    {
        $id = $this->otherFactory->id;
        $code = $this->deletionCode('factory', $id);
        $wrong = $code === '1234' ? '4321' : '1234';

        $this->actingAs($this->superAdmin)->deleteJson("/factory-list/{$id}", ['code' => $wrong])->assertUnprocessable();
        $this->assertDatabaseHas('factorys', ['id' => $id]);

        // A code is single use: the failed attempt consumed it.
        $this->actingAs($this->superAdmin)->deleteJson("/factory-list/{$id}", ['code' => $code])->assertUnprocessable();

        $code = $this->deletionCode('factory', $id);
        $this->actingAs($this->superAdmin)->deleteJson("/factory-list/{$id}", ['code' => $code])->assertNoContent();
        $this->assertDatabaseMissing('factorys', ['id' => $id]);
    }

    public function test_deleting_a_factory_removes_it_from_brand_lists(): void
    {
        $this->brand->forceFill(['factories' => $this->factory->id.',       '.$this->otherFactory->id])->save();

        $code = $this->deletionCode('factory', $this->otherFactory->id);
        $this->actingAs($this->superAdmin)->deleteJson("/factory-list/{$this->otherFactory->id}", ['code' => $code])->assertNoContent();

        $this->assertSame([$this->factory->id], $this->brand->fresh()->assignedFactoryIds());
    }

    public function test_suspending_a_factory_signs_its_people_out(): void
    {
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $this->factoryAdmin->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($this->superAdmin)->postJson("/suspand-factory/{$this->factory->id}")->assertOk();
        $this->assertSame(1, (int) $this->factory->fresh()->suspand);
        $this->assertDatabaseMissing('sessions', ['id' => 'abc']);

        $this->actingAs($this->superAdmin)->postJson("/unsuspand-factory/{$this->factory->id}")->assertOk();
        $this->assertSame(0, (int) $this->factory->fresh()->suspand);

        $this->actingAs($this->superAdmin)->get("/suspand-factory/{$this->factory->id}")->assertMethodNotAllowed();
    }

    public function test_brand_accounts_are_managed_by_super_admins(): void
    {
        $this->actingAs($this->superAdmin)->postJson('/brand-list', [
            'id' => -1, 'name' => 'Acme Retail', 'email' => 'acme@test.test',
            'factories' => $this->factory->id.',999999',
        ])->assertExactJson(['Created']);

        $brand = DB::table('users')->where('email', 'acme@test.test')->first();
        $this->assertSame(4, (int) $brand->roleId);
        $this->assertSame((string) $this->factory->id, $brand->factories, 'Unknown factory ids are dropped');

        $code = $this->deletionCode('brand', $brand->id);
        $this->actingAs($this->superAdmin)->deleteJson("/brand-list/{$brand->id}", ['code' => $code])->assertNoContent();
        $this->assertDatabaseMissing('users', ['id' => $brand->id]);
    }

    public function test_the_brand_endpoints_never_touch_other_users(): void
    {
        $this->actingAs($this->superAdmin)->getJson("/brand-list/{$this->factoryAdmin->id}/edit")->assertNotFound();
    }

    public function test_departments_and_sections_belong_to_the_current_factory(): void
    {
        $this->actingAs($this->factoryAdmin)->postJson('/department-list', ['id' => -1, 'name' => 'Cutting', 'factoryId' => $this->factory->id])->assertOk();
        $this->actingAs($this->factoryAdmin)->postJson('/department-list', ['id' => -1, 'name' => 'Cutting', 'factoryId' => $this->factory->id])
            ->assertUnprocessable()
            ->assertJson(['message' => 'already exits']);

        $department = DB::table('departments')->where('name', 'Cutting')->value('id');
        $this->actingAs($this->factoryAdmin)->postJson('/section-list', ['id' => -1, 'name' => 'Line 1', 'departmentId' => $department])->assertOk();
        $this->assertDatabaseHas('sections', ['name' => 'Line 1']);

        // Another factory's department is invisible.
        $foreign = $this->insertRow('departments', ['name' => 'Foreign', 'factoryId' => $this->otherFactory->id]);
        $this->actingAs($this->factoryAdmin)->getJson("/department-list/{$foreign}/edit")->assertNotFound();
        $this->actingAs($this->factoryAdmin)->deleteJson("/department-list/{$foreign}")->assertNotFound();
        $this->actingAs($this->factoryAdmin)->postJson('/department-list', ['id' => -1, 'name' => 'Sneaky', 'factoryId' => $this->otherFactory->id])->assertForbidden();

        $this->actingAs($this->factoryAdmin)->deleteJson("/department-list/{$department}")->assertSuccessful();
        $this->assertDatabaseMissing('sections', ['name' => 'Line 1']);
    }
}
