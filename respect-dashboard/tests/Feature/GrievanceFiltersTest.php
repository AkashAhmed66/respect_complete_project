<?php

namespace Tests\Feature;

use App\Exports\GrievanceExport;
use App\Models\Role;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

/** The grievance list: filters, the anonymous column and the worker id of non-anonymous grievances. */
class GrievanceFiltersTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
        DB::table('users')->where('id', $this->employee->id)->update(['companyId' => 'W-1042']);
    }

    /** `anonymus` keeps the app's original meaning: 1 = identity disclosed, 0 or NULL = anonymous. */
    private function ticket(string $number, array $attributes = []): int
    {
        return $this->insertRow('tickets', $attributes + [
            'topic' => 'Safety', 'title' => 'Title', 'details' => 'Details', 'status' => 'open',
            'factory_id' => $this->factory->id, 'user_id' => $this->employee->id, 'anonymus' => 0,
            'ticket_number' => $number, 'created_at' => '2026-01-10 06:00:00', 'updated_at' => '2026-01-10 06:00:00',
        ]);
    }

    private function rows(array $filters = [], $user = null): array
    {
        return collect($this->actingAs($user ?? $this->factoryAdmin)
            ->getJson('/ticket-list?'.http_build_query($this->dataTable(['length' => 50] + $filters)))
            ->assertOk()->json('data'))->keyBy('ticket_number')->all();
    }

    public function test_anonymous_shows_yes_or_no_and_the_worker_id_only_when_disclosed(): void
    {
        $this->ticket('ANON', ['anonymus' => 0]);
        $this->ticket('OLD', ['anonymus' => null]);
        $this->ticket('OPEN', ['anonymus' => Ticket::DISCLOSED]);

        $rows = $this->rows();

        $this->assertSame(['Yes', null], [$rows['ANON']['anonymous'], $rows['ANON']['worker_id']]);
        $this->assertSame(['Yes', null], [$rows['OLD']['anonymous'], $rows['OLD']['worker_id']]);
        $this->assertSame(['No', 'W-1042'], [$rows['OPEN']['anonymous'], $rows['OPEN']['worker_id']]);
    }

    public function test_the_list_filters_by_status_topic_anonymity_and_date(): void
    {
        $this->ticket('A', ['topic' => 'Safety', 'status' => 'open', 'created_at' => '2026-01-10 06:00:00']);
        $this->ticket('B', ['topic' => 'Food', 'status' => 'closed', 'anonymus' => Ticket::DISCLOSED, 'created_at' => '2026-02-10 06:00:00']);
        // 23:30 in Dhaka on 28 February is 17:30 UTC: it belongs to the 28th, not the 1st.
        $this->ticket('C', ['topic' => 'Food', 'status' => 'open', 'created_at' => '2026-02-28 17:30:00']);

        $this->assertSame(['B'], array_keys($this->rows(['status' => 'closed'])));
        $this->assertEqualsCanonicalizing(['B', 'C'], array_keys($this->rows(['topic' => 'Food'])));
        $this->assertSame(['B'], array_keys($this->rows(['anonymous' => 'no'])));
        $this->assertEqualsCanonicalizing(['A', 'C'], array_keys($this->rows(['anonymous' => 'yes'])));
        $this->assertSame(['A'], array_keys($this->rows(['date_to' => '2026-01-31'])));
        $this->assertEqualsCanonicalizing(['B', 'C'], array_keys($this->rows(['date_from' => '2026-02-01'])));
        $this->assertSame(['C'], array_keys($this->rows(['date_from' => '2026-02-28', 'date_to' => '2026-02-28'])));
        $this->assertSame(['C'], array_keys($this->rows(['topic' => 'Food', 'status' => 'open'])));

        $this->actingAs($this->factoryAdmin)->getJson('/ticket-list?'.http_build_query($this->dataTable(['status' => 'lost'])))
            ->assertUnprocessable();
        $this->actingAs($this->factoryAdmin)->getJson('/ticket-list?'.http_build_query($this->dataTable(['date_from' => '2026-03-01', 'date_to' => '2026-01-01'])))
            ->assertUnprocessable();
    }

    public function test_only_the_super_admins_platform_view_filters_by_factory(): void
    {
        $this->ticket('MINE');
        $this->ticket('THEIRS', ['factory_id' => $this->otherFactory->id]);

        // A factory admin cannot reach another factory through the filter.
        $this->assertSame(['MINE'], array_keys($this->rows(['factory' => $this->otherFactory->id])));
        $this->actingAs($this->factoryAdmin)->get('/ticket-management')->assertOk()
            ->assertViewHas('factories', fn ($factories) => $factories->isEmpty())
            ->assertDontSee('All factories');

        // The super admin, across all factories, sees them all and can narrow to one.
        $platform = $this->inFactory($this->superAdmin, 0);
        $this->actingAs($platform)->get('/ticket-management')->assertOk()->assertSee('All factories');
        $this->assertEqualsCanonicalizing(['MINE', 'THEIRS'], array_keys($this->rows([], $platform)));
        $rows = $this->rows(['factory' => $this->otherFactory->id], $platform);
        $this->assertSame(['THEIRS'], array_keys($rows));
        $this->assertSame('Other Textiles Ltd', $rows['THEIRS']['factory_name']);

        // Inside one factory the super admin sees only that factory, with no factory filter.
        $inside = $this->inFactory($this->superAdmin, $this->factory);
        $this->assertSame(['MINE'], array_keys($this->rows(['factory' => $this->otherFactory->id], $inside)));
    }

    public function test_the_topic_filter_lists_the_topics_in_use_in_the_factory(): void
    {
        $this->ticket('A', ['topic' => 'Safety']);
        $this->ticket('B', ['topic' => 'Food']);
        $this->ticket('C', ['topic' => 'Wages', 'factory_id' => $this->otherFactory->id]);

        $this->actingAs($this->factoryAdmin)->get('/ticket-management')->assertOk()
            ->assertViewHas('topics', fn ($topics) => $topics->all() === ['Food', 'Safety']);
    }

    public function test_the_export_follows_the_filters_and_shows_the_worker_id(): void
    {
        $this->ticket('A', ['status' => 'open']);
        $this->ticket('B', ['status' => 'closed', 'anonymus' => Ticket::DISCLOSED]);
        $this->actingAs($this->factoryAdmin)->get('/export-grievances?status=closed')->assertOk()->assertDownload();

        $export = new GrievanceExport(Ticket::query()->where('status', 'closed')->with('user'), null, 'Asia/Dhaka');
        $tickets = $export->collection();
        $this->assertSame(['B'], $tickets->pluck('ticket_number')->all());
        $this->assertContains('Worker ID', $export->headings());
    }

    public function test_a_disclosed_grievance_from_a_deleted_worker_shows_no_worker_id(): void
    {
        $gone = $this->makeUser(Role::EMPLOYEE, ['factory_id' => $this->factory->id]);
        $this->ticket('GONE', ['anonymus' => Ticket::DISCLOSED, 'user_id' => $gone->id]);
        $gone->delete();

        $this->assertSame(['No', null], [$this->rows()['GONE']['anonymous'], $this->rows()['GONE']['worker_id']]);
    }

    public function test_the_list_shows_the_evidence_photo_only_when_one_was_sent(): void
    {
        $this->ticket('NONE', ['imageUrl' => Ticket::NO_IMAGE]);
        $this->ticket('EMPTY', ['imageUrl' => '']);
        $this->ticket('PHOTO', ['imageUrl' => 'ticket-abc.jpg']);

        $rows = $this->rows();
        $this->assertNull($rows['NONE']['evidence_url']);
        $this->assertNull($rows['EMPTY']['evidence_url']);
        $this->assertSame(asset('images/ticket-abc.jpg'), $rows['PHOTO']['evidence_url']);
    }

    public function test_the_excel_export_embeds_each_evidence_photo_and_links_to_it(): void
    {
        $name = 'ticket-test-'.uniqid().'.jpg';
        copy(public_path('images/notice.jpg'), public_path('images/'.$name));

        try {
            $this->ticket('PHOTO', ['imageUrl' => $name, 'created_at' => '2026-01-12 06:00:00']);
            $this->ticket('MISSING', ['imageUrl' => 'ticket-gone.jpg', 'created_at' => '2026-01-11 06:00:00']);
            $this->ticket('NONE', ['imageUrl' => Ticket::NO_IMAGE]);

            $response = $this->actingAs($this->factoryAdmin)->get('/export-grievances')->assertOk();
            $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($response->getFile()->getPathname())->getActiveSheet();
            $rows = $sheet->toArray();

            $this->assertSame('Grievance Register - Demo Garments Ltd', $rows[0][0]);
            $headings = $rows[1];
            $evidence = array_search('Evidence', $headings, true);
            $link = array_search('Evidence Link', $headings, true);
            $this->assertNotFalse($evidence);
            $this->assertSame(['PHOTO', 'MISSING', 'NONE'], array_column(array_slice($rows, 2), 0));

            $this->assertSame(['', asset('images/'.$name)], [(string) $rows[2][$evidence], $rows[2][$link]]);
            $this->assertSame(['Photo not found on server', 'No photo'], [$rows[3][$evidence], $rows[4][$evidence]]);
            $this->assertSame('-', $rows[4][$link]);

            $column = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($link + 1);
            $this->assertSame(asset('images/'.$name), $sheet->getCell($column.'3')->getHyperlink()->getUrl());
            $drawings = $sheet->getDrawingCollection();
            $this->assertCount(1, $drawings);
            $this->assertSame(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($evidence + 1).'3', $drawings[0]->getCoordinates());
        } finally {
            @unlink(public_path('images/'.$name));
        }
    }

    public function test_the_platform_export_has_a_factory_column(): void
    {
        $this->ticket('A');
        $admin = $this->inFactory($this->superAdmin, 0);

        $response = $this->actingAs($admin)->get('/export-grievances')->assertOk();
        $rows = \PhpOffice\PhpSpreadsheet\IOFactory::load($response->getFile()->getPathname())->getActiveSheet()->toArray();
        $this->assertSame(['Ticket No', 'Factory'], array_slice($rows[1], 0, 2));
        $this->assertSame(['A', 'Demo Garments Ltd'], array_slice($rows[2], 0, 2));
    }
}
