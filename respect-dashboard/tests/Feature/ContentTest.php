<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

/** Publishing content (notice as the representative module) and tenant isolation. */
class ContentTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    private function notice(array $overrides = []): array
    {
        return $overrides + [
            'id' => -1,
            'title' => 'Fire drill on Monday',
            'description' => 'Everyone meets at gate 2.',
            'author' => 'HR',
            'departments' => 'Production,       Finishing',
        ];
    }

    public function test_a_factory_admin_publishes_a_notice_to_their_factory(): void
    {
        $this->push->shouldReceive('pushNotification')->once();

        $this->actingAs($this->factoryAdmin)->postJson('/notice-list', $this->notice())
            ->assertOk()
            ->assertExactJson(['Created']);

        $notice = DB::table('notices')->first();
        $this->assertSame('Fire drill on Monday', $notice->title);
        $this->assertSame($this->factory->id, (int) $notice->factory_id);
        $this->assertSame('notice.jpg', $notice->imageUrl);

        // The employee in "Production" gets an unread badge; nobody else does.
        $this->assertSame(1, (int) DB::table('notification_counts')->where('user_id', $this->employee->id)->value('notice_count'));
        $this->assertSame(1, DB::table('notification_counts')->count());
    }

    public function test_updating_keeps_the_record_in_its_factory_and_does_not_notify_again(): void
    {
        $this->push->shouldReceive('pushNotification')->once();
        $this->actingAs($this->factoryAdmin)->postJson('/notice-list', $this->notice())->assertOk();
        $id = DB::table('notices')->value('id');

        $this->actingAs($this->factoryAdmin)->postJson('/notice-list', $this->notice(['id' => $id, 'title' => 'Fire drill moved']))
            ->assertExactJson(['Updated']);

        $this->assertSame('Fire drill moved', DB::table('notices')->where('id', $id)->value('title'));
        $this->assertSame(1, (int) DB::table('notification_counts')->where('user_id', $this->employee->id)->value('notice_count'));
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->actingAs($this->factoryAdmin)->postJson('/notice-list', ['id' => -1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'description', 'author']);
    }

    public function test_uploads_must_be_images_and_get_a_server_chosen_name(): void
    {
        $this->actingAs($this->factoryAdmin)
            ->post('/notice-list', $this->notice(['image' => UploadedFile::fake()->create('shell.php', 1, 'application/x-php')]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');

        $this->actingAs($this->factoryAdmin)
            ->post('/notice-list', $this->notice(['image' => UploadedFile::fake()->image('photo.png')]), ['Accept' => 'application/json'])
            ->assertOk();

        $name = DB::table('notices')->value('imageUrl');
        $this->beforeApplicationDestroyed(fn () => File::delete(public_path('images/'.$name)));
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_]+\.png$/', $name);
        $this->assertFileExists(public_path('images/'.$name));
    }

    public function test_a_factory_admin_cannot_see_or_change_another_factorys_content(): void
    {
        $foreign = $this->insertRow('notices', [
            'title' => 'Other factory', 'description' => 'x', 'author' => 'y',
            'date' => now(), 'factory_id' => $this->otherFactory->id,
        ]);
        $this->actingAs($this->factoryAdmin);

        $this->getJson("/notice-list/{$foreign}/edit")->assertNotFound();
        $this->postJson('/notice-list', $this->notice(['id' => $foreign]))->assertNotFound();
        $this->deleteJson("/notice-list/{$foreign}")->assertNotFound();
        $this->getJson('/notice-list?'.http_build_query($this->dataTable()))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 0);

        $this->assertDatabaseHas('notices', ['id' => $foreign, 'title' => 'Other factory']);
    }

    public function test_the_platform_view_lists_every_factorys_content(): void
    {
        foreach ([$this->factory->id, $this->otherFactory->id, 0] as $factoryId) {
            $this->insertRow('notices', ['title' => "N{$factoryId}", 'description' => 'x', 'author' => 'y', 'date' => now(), 'factory_id' => $factoryId]);
        }

        $this->actingAs($this->superAdmin)->getJson('/notice-list?'.http_build_query($this->dataTable()))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 3);

        $this->actingAs($this->factoryAdmin)->getJson('/notice-list?'.http_build_query($this->dataTable()))
            // Its own, and the one posted for everyone; never another factory's.
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('data.0.title', 'N0')
            ->assertJsonPath('data.1.title', 'N'.$this->factory->id);
    }

    public function test_the_list_sorts_and_searches_by_column_name(): void
    {
        foreach (['Banana', 'apple', 'Cherry'] as $title) {
            $this->insertRow('notices', ['title' => $title, 'description' => 'x', 'author' => 'y', 'date' => now(), 'factory_id' => $this->factory->id]);
        }
        $query = fn (array $extra) => '/notice-list?'.http_build_query($this->dataTable($extra + [
            'columns' => [['data' => 'sl'], ['data' => 'title']],
        ]));

        $this->actingAs($this->factoryAdmin)->getJson($query(['order' => [['column' => 1, 'dir' => 'asc']]]))
            ->assertJsonPath('data.0.title', 'apple')
            ->assertJsonPath('data.0.sl', 1);

        $this->actingAs($this->factoryAdmin)->getJson($query(['search' => ['value' => 'err']]))
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.title', 'Cherry');

        // An unknown column (or SQL) in the order falls back to newest first.
        $this->actingAs($this->factoryAdmin)->getJson($query(['columns' => [['data' => 'title; drop table users']], 'order' => [['column' => 0, 'dir' => 'asc']]]))
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Cherry');
    }

    public function test_deleting_withdraws_the_unread_badge(): void
    {
        $this->actingAs($this->factoryAdmin)->postJson('/notice-list', $this->notice())->assertOk();
        $id = DB::table('notices')->value('id');

        $this->actingAs($this->factoryAdmin)->deleteJson("/notice-list/{$id}")->assertNoContent();

        $this->assertDatabaseMissing('notices', ['id' => $id]);
        $this->assertSame(0, (int) DB::table('notification_counts')->where('user_id', $this->employee->id)->value('notice_count'));
    }

    public function test_a_super_admin_in_the_platform_view_publishes_to_every_factory(): void
    {
        $this->actingAs($this->superAdmin)->postJson('/notice-list', $this->notice(['audience' => json_encode(['mode' => 'all'])]))->assertOk();

        $row = DB::table('notices')->first();
        $this->assertSame(0, (int) $row->factory_id);
        $this->assertSame(1, (int) $row->by_platform);
        $this->assertSame($this->superAdmin->id, (int) $row->posted_by);
    }

    public function test_every_content_module_saves_and_deletes(): void
    {
        $category = $this->insertRow('tipscategories', ['category' => 'Health', 'logoUrl' => 'health.png']);
        $cases = [
            'tips' => ['title' => 'Drink water', 'description' => 'Stay hydrated', 'category' => $category, 'link' => 'https://example.test'],
            'training' => ['title' => 'Safety', 'description' => 'PPE basics'],
            'survey' => ['title' => 'Quiz', 'description' => 'Fire safety', 'endDate' => now()->addWeek()->format('Y-m-d H:i')],
            'happiness' => ['title' => 'Q4 survey', 'description' => 'How are you?'],
        ];

        foreach ($cases as $module => $fields) {
            $response = $this->actingAs($this->factoryAdmin)->postJson("/{$module}-list", $fields + ['id' => -1, 'author' => 'HR', 'departments' => 'Production']);
            $response->assertOk();
            $this->assertSame('Created', $response->json(), "{$module} create");

            $rows = $this->actingAs($this->factoryAdmin)->getJson("/{$module}-list?".http_build_query($this->dataTable()))->assertOk()->json('data');
            $this->assertCount(1, $rows, "{$module} list");

            $this->actingAs($this->factoryAdmin)->deleteJson("/{$module}-list/{$rows[0]['id']}")->assertNoContent();
        }
    }

    public function test_a_new_satisfaction_survey_gets_the_standard_questions(): void
    {
        $this->actingAs($this->factoryAdmin)->postJson('/happiness-list', ['id' => -1, 'title' => 'Q4', 'description' => 'x', 'author' => 'HR'])->assertOk();

        $surveyId = DB::table('happiness')->value('id');
        $this->assertGreaterThan(0, DB::table('happy_questions')->where('happy_id', $surveyId)->count());
    }

    public function test_content_saved_without_a_picture_gets_the_default_picture(): void
    {
        $admin = $this->actingAs($this->factoryAdmin);
        $admin->postJson('/notice-list', ['id' => -1, 'title' => 'Fire drill', 'description' => 'At noon', 'author' => 'HR'])->assertOk();
        $admin->postJson('/happiness-list', ['id' => -1, 'title' => 'Q4', 'description' => 'x'])->assertOk();

        $this->assertSame('notice.jpg', DB::table('notices')->value('imageUrl'));
        $this->assertSame('happinesss.jpg', DB::table('happiness')->value('imageUrl'));
    }

    public function test_the_migration_fills_in_missing_pictures_only(): void
    {
        $factory = $this->factoryAdmin->factory_id;
        $notice = ['description' => 'x', 'date' => now(), 'author' => 'HR', 'factory_id' => $factory];
        $blank = $this->insertRow('notices', ['title' => 'Blank', 'imageUrl' => ''] + $notice);
        $own = $this->insertRow('notices', ['title' => 'Own', 'imageUrl' => 'own.jpg'] + $notice);
        $survey = $this->insertRow('happiness', ['title' => 'Q4', 'factory_id' => $factory, 'imageUrl' => null]);

        (require database_path('migrations/2026_12_19_000000_fill_default_content_images.php'))->up();

        $this->assertSame('notice.jpg', DB::table('notices')->where('id', $blank)->value('imageUrl'));
        $this->assertSame('own.jpg', DB::table('notices')->where('id', $own)->value('imageUrl'));
        $this->assertSame('happinesss.jpg', DB::table('happiness')->where('id', $survey)->value('imageUrl'));
    }
}
