<?php

namespace Tests\Feature;

use App\Mail\DeleteFactoryMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

/** "Delete the rows ticked in a table": one request, the same rules as deleting a row by itself. */
class BulkDeleteTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    private function notice(int $factoryId, string $title = 'Notice'): int
    {
        return $this->insertRow('notices', [
            'title' => $title, 'description' => 'x', 'author' => 'HR', 'date' => now(),
            'factory_id' => $factoryId, 'departments' => 'Production',
        ]);
    }

    public function test_the_ticked_notices_are_deleted_together_and_their_badges_lowered(): void
    {
        $a = $this->notice($this->factory->id, 'A');
        $b = $this->notice($this->factory->id, 'B');
        $keep = $this->notice($this->factory->id, 'Keep');
        DB::table('notification_counts')->insert(['user_id' => $this->employee->id, 'factory_id' => $this->factory->id, 'notice_count' => 3, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($this->factoryAdmin)->postJson('/notice-list/bulk-delete', ['ids' => [$a, $b]])
            ->assertOk()
            ->assertExactJson(['deleted' => 2, 'skipped' => 0, 'failed' => 0]);

        $this->assertDatabaseMissing('notices', ['id' => $a]);
        $this->assertDatabaseMissing('notices', ['id' => $b]);
        $this->assertDatabaseHas('notices', ['id' => $keep]);
        $this->assertSame(1, (int) DB::table('notification_counts')->where('user_id', $this->employee->id)->value('notice_count'));
    }

    public function test_rows_of_another_factory_and_missing_rows_are_skipped_not_deleted(): void
    {
        $mine = $this->notice($this->factory->id);
        $foreign = $this->notice($this->otherFactory->id);

        $this->actingAs($this->factoryAdmin)->postJson('/notice-list/bulk-delete', ['ids' => [$mine, $foreign, 999999]])
            ->assertOk()
            ->assertExactJson(['deleted' => 1, 'skipped' => 2, 'failed' => 0]);

        $this->assertDatabaseMissing('notices', ['id' => $mine]);
        $this->assertDatabaseHas('notices', ['id' => $foreign]);
    }

    public function test_the_selection_must_be_a_sensible_list_of_ids(): void
    {
        $this->actingAs($this->factoryAdmin)->postJson('/notice-list/bulk-delete', [])->assertJsonValidationErrors('ids');
        $this->actingAs($this->factoryAdmin)->postJson('/notice-list/bulk-delete', ['ids' => []])->assertJsonValidationErrors('ids');
        $this->actingAs($this->factoryAdmin)->postJson('/notice-list/bulk-delete', ['ids' => ['x']])->assertJsonValidationErrors('ids.0');
        $this->actingAs($this->factoryAdmin)->postJson('/notice-list/bulk-delete', ['ids' => range(1, 101)])->assertJsonValidationErrors('ids');
    }

    public function test_someone_who_may_not_manage_the_content_cannot_bulk_delete_it(): void
    {
        $id = $this->notice($this->factory->id);

        $this->actingAs($this->employee)->postJson('/notice-list/bulk-delete', ['ids' => [$id]])->assertForbidden();
        $this->assertDatabaseHas('notices', ['id' => $id]);
    }

    public function test_every_table_has_its_bulk_delete_route(): void
    {
        foreach (['notice', 'tips', 'training', 'survey', 'happiness', 'question', 'happy-question', 'ticket', 'department', 'section', 'user', 'factory', 'brand'] as $name) {
            $this->assertTrue(app('router')->has("{$name}-list.bulk-destroy"), "{$name}-list.bulk-destroy is missing");
        }
    }

    public function test_deleting_grievances_takes_their_conversations_along(): void
    {
        $mk = fn () => $this->insertRow('tickets', [
            'topic' => 'Safety', 'title' => 'T', 'details' => 'd', 'factory_id' => $this->factory->id,
            'status' => 'open', 'user_id' => $this->employee->id, 'anonymus' => 0, 'ticket_number' => 'T'.random_int(10000, 99999),
        ]);
        [$one, $two] = [$mk(), $mk()];
        foreach ([$one, $two] as $ticket) {
            DB::table('ticket_responses')->insert(['ticket_id' => $ticket, 'from' => 'user', 'response' => 'hello', 'created_at' => now(), 'updated_at' => now()]);
        }

        $this->actingAs($this->factoryAdmin)->postJson('/ticket-list/bulk-delete', ['ids' => [$one, $two]])
            ->assertExactJson(['deleted' => 2, 'skipped' => 0, 'failed' => 0]);

        $this->assertSame(0, DB::table('tickets')->count());
        $this->assertSame(0, DB::table('ticket_responses')->count());
    }

    public function test_deleting_departments_takes_their_sections_along(): void
    {
        $department = $this->insertRow('departments', ['name' => 'Cutting', 'factoryId' => $this->factory->id]);
        $this->insertRow('sections', ['name' => 'Line 1', 'departmentId' => $department]);
        $other = $this->insertRow('departments', ['name' => 'Other', 'factoryId' => $this->otherFactory->id]);

        $this->actingAs($this->factoryAdmin)->postJson('/department-list/bulk-delete', ['ids' => [$department, $other]])
            ->assertExactJson(['deleted' => 1, 'skipped' => 1, 'failed' => 0]);

        $this->assertDatabaseMissing('departments', ['id' => $department]);
        $this->assertSame(0, DB::table('sections')->where('departmentId', $department)->count());
        $this->assertDatabaseHas('departments', ['id' => $other]);
    }

    public function test_people_can_be_deleted_in_bulk_but_never_your_own_account(): void
    {
        $one = $this->makeUser(3, ['factory_id' => $this->factory->id]);
        $two = $this->makeUser(3, ['factory_id' => $this->factory->id]);
        $foreign = $this->makeUser(3, ['factory_id' => $this->otherFactory->id]);

        $this->actingAs($this->factoryAdmin)
            ->postJson('/user-list/bulk-delete', ['ids' => [$one->id, $two->id, $foreign->id, $this->factoryAdmin->id]])
            ->assertExactJson(['deleted' => 2, 'skipped' => 2, 'failed' => 0]);

        $this->assertDatabaseMissing('users', ['id' => $one->id]);
        $this->assertDatabaseMissing('users', ['id' => $two->id]);
        $this->assertDatabaseHas('users', ['id' => $foreign->id]);
        $this->assertDatabaseHas('users', ['id' => $this->factoryAdmin->id]);
    }

    /** The code mailed for a selection, read from the mail. */
    private function codeFor(string $type, array $ids): string
    {
        Mail::fake();
        $this->actingAs($this->superAdmin)->postJson('/confirm-delete', ['type' => $type, 'ids' => $ids])->assertOk()->assertJson(['sent' => true]);

        $code = null;
        Mail::assertSent(DeleteFactoryMail::class, function (DeleteFactoryMail $mail) use (&$code, $ids) {
            $code = substr($mail->details['body'], -4);
            $this->assertStringContainsString('deleting '.count($ids), $mail->details['title']);

            return true;
        });

        return $code;
    }

    public function test_several_factories_are_deleted_with_one_code_for_exactly_that_selection(): void
    {
        $extra = $this->makeFactory('Third Mill');
        $ids = [$this->otherFactory->id, $extra->id];
        $code = $this->codeFor('factory', $ids);
        $wrong = $code === '1234' ? '4321' : '1234';

        $this->actingAs($this->superAdmin)->postJson('/factory-list/bulk-delete', ['ids' => $ids, 'code' => $wrong])->assertUnprocessable();
        $this->assertDatabaseHas('factorys', ['id' => $extra->id]);

        // The failed attempt used the code up.
        $this->actingAs($this->superAdmin)->postJson('/factory-list/bulk-delete', ['ids' => $ids, 'code' => $code])->assertUnprocessable();

        $code = $this->codeFor('factory', $ids);
        // A code for these two factories does not delete a different pair.
        $this->actingAs($this->superAdmin)->postJson('/factory-list/bulk-delete', ['ids' => [$this->otherFactory->id], 'code' => $code])->assertUnprocessable();
        $this->assertDatabaseHas('factorys', ['id' => $this->otherFactory->id]);

        $code = $this->codeFor('factory', $ids);
        $this->actingAs($this->superAdmin)->postJson('/factory-list/bulk-delete', ['ids' => $ids, 'code' => $code])
            ->assertExactJson(['deleted' => 2, 'skipped' => 0, 'failed' => 0]);
        $this->assertDatabaseMissing('factorys', ['id' => $extra->id]);
        $this->assertDatabaseMissing('factorys', ['id' => $this->otherFactory->id]);
        $this->assertDatabaseHas('factorys', ['id' => $this->factory->id]);
    }

    public function test_asking_for_a_code_for_a_factory_that_does_not_exist_is_refused(): void
    {
        Mail::fake();
        $this->actingAs($this->superAdmin)->postJson('/confirm-delete', ['type' => 'factory', 'ids' => [$this->factory->id, 999999]])->assertNotFound();
        Mail::assertNothingSent();
    }

    public function test_brand_accounts_are_deleted_in_bulk_with_a_code_and_other_users_are_untouched(): void
    {
        $second = $this->makeUser(4, ['factory_id' => null, 'factories' => (string) $this->factory->id]);
        $ids = [$this->brand->id, $second->id];
        $code = $this->codeFor('brand', $ids);

        $this->actingAs($this->superAdmin)->postJson('/brand-list/bulk-delete', ['ids' => $ids, 'code' => $code])
            ->assertExactJson(['deleted' => 2, 'skipped' => 0, 'failed' => 0]);

        $this->assertDatabaseMissing('users', ['id' => $this->brand->id]);
        $this->assertDatabaseHas('users', ['id' => $this->employee->id]);
    }

    public function test_a_brand_code_cannot_delete_ordinary_users(): void
    {
        $ids = [$this->employee->id];
        Mail::fake();
        $this->actingAs($this->superAdmin)->postJson('/confirm-delete', ['type' => 'brand', 'ids' => $ids])->assertNotFound();
    }
}
