<?php

namespace Tests\Feature;

use App\Exports\ContentExport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

/** The filter bars of the five content pages and their Excel downloads. */
class ContentFiltersTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    private function notice(string $title, string $author, string $departments, string $date, ?int $factory = null): int
    {
        return $this->insertRow('notices', [
            'title' => $title, 'description' => 'Body', 'author' => $author, 'departments' => $departments, 'date' => $date,
            'imageUrl' => 'notice.jpg', 'factory_id' => $factory ?? $this->factory->id,
        ]);
    }

    private function titles(string $url): array
    {
        $json = $this->actingAs($this->factoryAdmin)->getJson($url)->assertOk()->json();

        return collect($json['data'])->pluck('title')->sort()->values()->all();
    }

    private function seedNotices(): void
    {
        $this->notice('Fire drill', 'HR Team', 'Production,       Finishing', '2026-12-01 09:00:00');
        $this->notice('Pay day', 'Accounts', 'Finishing', '2026-12-10 12:00:00');
        $this->notice('Canteen', 'HR Team', 'Pre-Production', '2026-12-20 23:59:00');
        $this->notice('Other factory', 'HR Team', 'Production', '2026-12-10 12:00:00', $this->otherFactory->id);
    }

    public function test_the_list_is_filtered_by_author(): void
    {
        $this->seedNotices();

        $this->assertSame(['Canteen', 'Fire drill'], $this->titles('/notice-list?author=hr'));
        $this->assertSame(['Pay day'], $this->titles('/notice-list?author=Accounts'));
    }

    public function test_the_department_filter_matches_whole_department_names(): void
    {
        $this->seedNotices();

        // "Production" must not match "Pre-Production", but does match inside a list.
        $this->assertSame(['Fire drill'], $this->titles('/notice-list?department=Production'));
        $this->assertSame(['Fire drill', 'Pay day'], $this->titles('/notice-list?department=Finishing'));
        $this->assertSame(['Canteen'], $this->titles('/notice-list?department=Pre-Production'));
    }

    public function test_the_date_range_includes_both_days_and_filters_combine(): void
    {
        $this->seedNotices();

        $this->assertSame(['Pay day'], $this->titles('/notice-list?date_from=2026-12-10&date_to=2026-12-10'));
        $this->assertSame(['Canteen'], $this->titles('/notice-list?date_to=2026-12-20&date_from=2026-12-20'));
        $this->assertSame(['Fire drill'], $this->titles('/notice-list?date_from=2026-12-01&date_to=2026-12-15&author=HR'));
    }

    public function test_filters_never_reach_into_another_factory(): void
    {
        $this->seedNotices();

        $this->assertNotContains('Other factory', $this->titles('/notice-list?department=Production'));
        $this->assertNotContains('Other factory', $this->titles('/notice-list'));
    }

    public function test_bad_filter_values_are_refused(): void
    {
        $this->actingAs($this->factoryAdmin)->getJson('/notice-list?date_from=yesterday')->assertUnprocessable();
        $this->actingAs($this->factoryAdmin)->getJson('/notice-list?date_from=2026-12-10&date_to=2026-12-01')->assertUnprocessable();
        $this->actingAs($this->factoryAdmin)->get('/survey-export?status=maybe')->assertSessionHasErrors('status');
    }

    public function test_tips_filter_by_category(): void
    {
        DB::table('tipscategories')->insert([['category' => 'Safety', 'logoUrl' => 'a.jpg'], ['category' => 'Health', 'logoUrl' => 'b.jpg']]);
        [$safety, $health] = DB::table('tipscategories')->orderBy('id')->pluck('id')->all();
        foreach ([['Wear boots', $safety], ['Drink water', $health]] as [$title, $category]) {
            $this->insertRow('tips', ['title' => $title, 'description' => 'x', 'author' => 'HR', 'departments' => 'Production', 'categoryId' => $category, 'date' => now(), 'imageUrl' => 'tips.jpg', 'factory_id' => $this->factory->id]);
        }

        $this->assertSame(['Drink water'], $this->titles("/tips-list?category={$health}"));
    }

    public function test_quizzes_filter_by_status_and_surveys_have_no_author_filter(): void
    {
        $base = ['author' => 'HR', 'departments' => 'Production', 'date' => now(), 'imageUrl' => 'survey.jpg', 'factory_id' => $this->factory->id];
        $this->insertRow('surveys', ['title' => 'Draft one', 'draft' => 1, 'endDate' => now()->addWeek()] + $base);
        $this->insertRow('surveys', ['title' => 'Live one', 'draft' => 0, 'endDate' => now()->addWeek()] + $base);
        $this->insertRow('surveys', ['title' => 'Over one', 'draft' => 0, 'endDate' => now()->subWeek()] + $base);

        $this->assertSame(['Draft one'], $this->titles('/survey-list?status=draft'));
        $this->assertSame(['Live one'], $this->titles('/survey-list?status=live'));
        $this->assertSame(['Over one'], $this->titles('/survey-list?status=ended'));

        $this->insertRow('happiness', ['title' => 'Mood', 'draft' => 0, 'departments' => 'Production', 'date' => now(), 'factory_id' => $this->factory->id]);
        // Surveys have no author, so the filter is ignored rather than breaking the list.
        $this->assertSame(['Mood'], $this->titles('/happiness-list?author=anyone'));
    }

    public function test_the_download_follows_the_filters_and_the_search(): void
    {
        $this->seedNotices();
        Excel::fake();

        $this->actingAs($this->factoryAdmin)->get('/notice-export?author=HR&department=Production&search=Fire')->assertOk();

        Excel::assertDownloaded('notices-'.now()->format('Y-m-d').'.xlsx', function (ContentExport $export) {
            $this->assertSame(['Fire drill'], $export->collection()->pluck('title')->all());
            $this->assertSame(['Sl', 'Title', 'Description', 'Author', 'Departments', 'Published'], $export->headings());
            $this->assertSame([1, 'Fire drill', 'Body', 'HR Team', 'Production, Finishing', '2026-12-01 09:00'], $export->map($export->collection()->first()));

            return true;
        });
    }

    public function test_the_download_never_includes_another_factorys_content_but_the_platform_view_adds_a_factory_column(): void
    {
        $this->seedNotices();
        Excel::fake();

        $this->actingAs($this->factoryAdmin)->get('/notice-export')->assertOk();
        Excel::assertDownloaded('notices-'.now()->format('Y-m-d').'.xlsx', function (ContentExport $export) {
            $this->assertNotContains('Other factory', $export->collection()->pluck('title')->all());
            $this->assertNotContains('Factory', $export->headings());

            return true;
        });

        $this->actingAs($this->superAdmin)->get('/notice-export')->assertOk();
        Excel::assertDownloaded('notices-'.now()->format('Y-m-d').'.xlsx', function (ContentExport $export) {
            $this->assertContains('Other factory', $export->collection()->pluck('title')->all());
            $this->assertSame('Factory', $export->headings()[1]);

            return true;
        });
    }

    public function test_viewers_without_the_view_permission_cannot_download(): void
    {
        $this->actingAs($this->employee)->get('/notice-export')->assertStatus(302);
        $this->get('/notice-export')->assertRedirect(route('login'));
    }
}
