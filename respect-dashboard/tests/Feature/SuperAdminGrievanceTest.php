<?php

namespace Tests\Feature;

use App\Services\FirebaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

/** A super admin opens a grievance with chosen workers; it shows in their app and they can reply. */
class SuperAdminGrievanceTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
        $this->insertRow('departments', ['name' => 'Production', 'factoryId' => $this->factory->id]);
        $this->insertRow('departments', ['name' => 'Finishing', 'factoryId' => $this->factory->id]);
    }

    private function body(array $workerIds, array $extra = []): array
    {
        return $extra + [
            'factory_id' => $this->factory->id, 'user_ids' => $workerIds, 'topic' => 'HealthSafety',
            'title' => 'About your safety shoes', 'details' => '<p>Please <strong>collect</strong> them.</p>',
        ];
    }

    public function test_each_chosen_worker_gets_their_own_grievance_a_first_message_a_badge_and_a_push(): void
    {
        $second = $this->makeUser(3, ['factory_id' => $this->factory->id, 'department' => 'Finishing']);
        $untouched = $this->makeUser(3, ['factory_id' => $this->factory->id, 'department' => 'Finishing']);
        $this->push->shouldReceive('pushChat')->twice()->withArgs(fn ($screen, $ticket, $event) => $screen === 'ViewTicketScreen' && $event === FirebaseService::CHAT_SENT);

        $this->actingAs($this->superAdmin)->postJson('/ticket-list/send', $this->body([$this->employee->id, $second->id]))
            ->assertOk()->assertExactJson(['created' => 2]);

        $tickets = DB::table('tickets')->orderBy('id')->get();
        $this->assertCount(2, $tickets);
        foreach ($tickets as $ticket) {
            $this->assertSame($this->factory->id, (int) $ticket->factory_id);
            $this->assertSame(1, (int) $ticket->by_platform);
            $this->assertSame($this->superAdmin->id, (int) $ticket->posted_by);
            $this->assertSame('open', $ticket->status);
            $this->assertSame(1, (int) $ticket->anonymus);            // a named worker, not anonymous
            $this->assertSame('HealthSafety', $ticket->topic);
            $this->assertSame('Please collect them.', $ticket->details);
            $this->assertSame('<p>Please <strong>collect</strong> them.</p>', $ticket->details_html);
            $this->assertSame('RES-'.str_pad((string) $ticket->id, 6, '0', STR_PAD_LEFT), $ticket->ticket_number);
            $this->assertSame(1, DB::table('ticket_responses')->where('ticket_id', $ticket->id)->where('from', 'admin')->count());
        }
        $this->assertEqualsCanonicalizing([$this->employee->id, $second->id], $tickets->pluck('user_id')->map(fn ($id) => (int) $id)->all());
        $this->assertSame(1, (int) DB::table('notification_counts')->where('user_id', $this->employee->id)->value('ticket_count'));
        $this->assertSame(0, (int) DB::table('notification_counts')->where('user_id', $untouched->id)->value('ticket_count'));
    }

    public function test_only_workers_of_that_factory_can_be_chosen(): void
    {
        $foreign = $this->makeUser(3, ['factory_id' => $this->otherFactory->id]);

        $this->actingAs($this->superAdmin)->postJson('/ticket-list/send', $this->body([$this->employee->id, $foreign->id]))->assertJsonValidationErrors('user_ids');
        $this->actingAs($this->superAdmin)->postJson('/ticket-list/send', $this->body([$this->factoryAdmin->id]))->assertJsonValidationErrors('user_ids'); // an admin is not a worker
        $this->assertSame(0, DB::table('tickets')->count());
    }

    public function test_the_form_is_validated(): void
    {
        $send = fn (array $extra) => $this->actingAs($this->superAdmin)->postJson('/ticket-list/send', $this->body([$this->employee->id], $extra));

        $send(['user_ids' => []])->assertJsonValidationErrors('user_ids');
        $send(['topic' => 'Nonsense'])->assertJsonValidationErrors('topic');
        $send(['title' => ''])->assertJsonValidationErrors('title');
        $send(['details' => '<p><br></p>'])->assertJsonValidationErrors('details');
        $send(['user_ids' => range(1, 201)])->assertJsonValidationErrors('user_ids');
        $this->assertSame(0, DB::table('tickets')->count());
    }

    public function test_only_a_super_admin_can_send_and_nothing_is_opened_without_the_right(): void
    {
        $this->actingAs($this->factoryAdmin)->postJson('/ticket-list/send', $this->body([$this->employee->id]))->assertForbidden();
        $this->actingAs($this->factoryAdmin)->getJson('/grievance-recipients?factory_id='.$this->factory->id)->assertForbidden();
        $this->assertSame(0, DB::table('tickets')->count());
    }

    public function test_the_recipient_list_filters_by_department_and_search(): void
    {
        $finishing = $this->makeUser(3, ['factory_id' => $this->factory->id, 'department' => 'Finishing', 'name' => 'Rahim Uddin', 'companyId' => 'W-77']);
        $this->makeUser(3, ['factory_id' => $this->otherFactory->id, 'department' => 'Finishing', 'name' => 'Elsewhere']);

        $all = $this->actingAs($this->superAdmin)->getJson('/grievance-recipients?factory_id='.$this->factory->id)->assertOk();
        $this->assertSame(2, $all->json('total')); // the Production employee and Rahim; no admins, nobody from another factory

        $byDepartment = $this->actingAs($this->superAdmin)->getJson('/grievance-recipients?factory_id='.$this->factory->id.'&department=Finishing')->json('workers');
        $this->assertSame([$finishing->id], array_column($byDepartment, 'id'));

        $bySearch = $this->actingAs($this->superAdmin)->getJson('/grievance-recipients?factory_id='.$this->factory->id.'&q=W-77')->json('workers');
        $this->assertSame('Rahim Uddin', $bySearch[0]['name']);
    }

    public function test_a_picture_can_go_with_it_and_the_grievance_shows_in_the_dashboard_list_as_from_the_super_admin(): void
    {
        $admin = $this->inFactory($this->superAdmin, $this->factory);
        $file = UploadedFile::fake()->image('shoes.png', 300, 200);

        $this->actingAs($admin)->post('/ticket-list/send', $this->body([$this->employee->id]) + ['image' => $file], ['Accept' => 'application/json'])->assertOk();

        $ticket = DB::table('tickets')->first();
        $this->assertMatchesRegularExpression('/^\d+_[a-z0-9]{10}\.png$/', $ticket->imageUrl);
        @unlink(public_path('images/'.$ticket->imageUrl));

        $row = $this->actingAs($admin)->getJson('/ticket-list?'.http_build_query($this->dataTable()))->assertOk()->json('data.0');
        $this->assertTrue($row['by_platform']);
    }
}
