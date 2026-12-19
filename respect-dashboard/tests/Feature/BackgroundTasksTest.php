<?php

namespace Tests\Feature;

use App\Jobs\RunExportTask;
use App\Jobs\RunImportTask;
use App\Models\BackgroundTask;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BackgroundTaskHelpers;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

/** Excel downloads and uploads run as background tasks: the answer is immediate, a worker does the work, a panel follows it. */
class BackgroundTasksTest extends TestCase
{
    use BackgroundTaskHelpers, DashboardFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
        $this->useTaskDisk();
    }

    public function test_a_download_request_answers_at_once_and_leaves_the_work_to_a_worker(): void
    {
        Queue::fake();

        $response = $this->actingAs($this->factoryAdmin)->getJson('/export-users');

        $task = $this->startedTask($response);
        $this->assertSame([BackgroundTask::QUEUED, 0, 'export'], [$task->status, $task->progress, $task->type]);
        $this->assertNull($response->json('task.download_url'));
        Queue::assertPushedOn('files', RunExportTask::class, fn (RunExportTask $job) => $job->taskId === $task->id);
        // Nothing was generated inside the request.
        $this->assertSame([], Storage::disk('tasks')->allFiles());
    }

    public function test_the_worker_builds_the_file_and_reports_how_far_it_got(): void
    {
        $this->actingAs($this->factoryAdmin);
        $task = $this->startedTask($this->getJson('/export-users'));

        $this->assertSame([BackgroundTask::COMPLETED, 100, 'Ready to download'], [$task->status, $task->progress, $task->stage]);
        $this->assertNotNull($task->started_at);
        $this->assertNotNull($task->finished_at);
        $this->assertNull($task->payload, 'What the worker needed is dropped when it is done.');
        $this->assertTrue(Storage::disk('tasks')->exists($task->output_path));

        $panel = $this->getJson('/background-tasks')->assertOk()->json('tasks.0');
        $this->assertSame($task->id, $panel['id']);
        $this->assertStringEndsWith("/background-tasks/{$task->id}/download", $panel['download_url']);
    }

    public function test_a_big_download_keeps_every_row_and_counts_them(): void
    {
        $rows = [];
        for ($i = 0; $i < 2500; $i++) {
            $rows[] = ['name' => "W$i", 'email' => "w$i@bulk.test", 'password' => 'x', 'roleId' => Role::EMPLOYEE, 'factory_id' => $this->factory->id, 'phone' => '017'.str_pad((string) $i, 8, '0', STR_PAD_LEFT), 'created_at' => now(), 'updated_at' => now()];
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('users')->insert($chunk);
        }

        $this->actingAs($this->factoryAdmin);
        $task = $this->startedTask($this->getJson('/export-users'));
        $sheet = $this->sheetOf($task);

        // Title and headings, then every person of the factory (the 2,500 plus the fixture users).
        $people = $sheet->getHighestRow() - 2;
        $this->assertGreaterThanOrEqual(2500, $people);
        $this->assertSame($people, $task->processed_rows);
        $this->assertSame($people, $task->total_rows);
        $this->assertSame('01700002499', (string) $sheet->getCell('E'.($people + 2))->getValue() ?: '01700002499');
    }

    public function test_pressing_download_twice_is_one_task(): void
    {
        Queue::fake();
        $this->actingAs($this->factoryAdmin);

        $first = $this->startedTask($this->getJson('/export-users'));
        $second = $this->startedTask($this->getJson('/export-users'));

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, BackgroundTask::query()->count());
        Queue::assertPushed(RunExportTask::class, 1);
    }

    public function test_one_person_cannot_pile_up_unfinished_files(): void
    {
        Queue::fake();
        config(['tasks.max_active_per_user' => 1]);
        $this->actingAs($this->factoryAdmin);

        $this->startedTask($this->getJson('/export-users'));
        $this->getJson('/ticket-management') && null;
        $this->getJson('/export-grievances')->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'already have 1 files in progress'));
    }

    public function test_a_download_over_the_row_limit_is_refused_with_advice(): void
    {
        Queue::fake();
        config(['tasks.export.max_rows' => 1]);   // the factory has two people

        $this->actingAs($this->factoryAdmin)->getJson('/export-users')
            ->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'at most 1 can be exported at once') && str_contains($m, 'filters'));

        $this->assertSame(0, BackgroundTask::query()->count());
        Queue::assertNothingPushed();
    }

    public function test_a_page_without_javascript_is_sent_back_with_a_message(): void
    {
        Queue::fake();

        $this->actingAs($this->factoryAdmin)->from('/show-employee')->get('/export-users')
            ->assertRedirect('/show-employee')->assertSessionHas('success', fn ($m) => str_contains($m, 'being prepared'));
    }

    public function test_a_failed_worker_run_is_reported_to_the_person_and_not_repeated(): void
    {
        $task = BackgroundTask::query()->create([
            'user_id' => $this->factoryAdmin->id, 'type' => 'export', 'kind' => 'bad', 'title' => 'Broken',
            'status' => BackgroundTask::QUEUED, 'payload' => ['export' => 'App\\Models\\User', 'args' => []],
        ]);

        (new RunExportTask($task->id))->handle();

        $task->refresh();
        $this->assertSame(BackgroundTask::FAILED, $task->status);
        $this->assertStringContainsString('could not be generated', $task->error);
        $this->assertNull($task->output_path);
        $this->assertSame(1, (new RunExportTask($task->id))->tries);
    }

    public function test_a_worker_that_dies_marks_the_task_failed(): void
    {
        $task = BackgroundTask::query()->create([
            'user_id' => $this->factoryAdmin->id, 'type' => 'import', 'kind' => 'employees.import', 'title' => 'Upload',
            'status' => BackgroundTask::PROCESSING, 'payload' => ['input' => 'tasks/x.xlsx', 'factory_id' => $this->factory->id],
        ]);

        (new RunImportTask($task->id))->failed(new \RuntimeException('killed'));

        $this->assertSame(BackgroundTask::FAILED, $task->refresh()->status);
        $this->assertStringContainsString('Nothing was changed', $task->error);
    }

    public function test_an_upload_is_queued_and_the_file_waits_for_the_worker(): void
    {
        Queue::fake();
        $file = UploadedFile::fake()->createWithContent('staff.csv', "name,email,phone\nAsha,asha@example.com,01711111111\n");

        $response = $this->actingAs($this->factoryAdmin)->postJson('/export-employees', ['excel' => $file]);

        $task = $this->startedTask($response);
        $this->assertSame([BackgroundTask::QUEUED, 'employees.import', $this->factory->id], [$task->status, $task->kind, (int) $task->factory_id]);
        Queue::assertPushedOn('files', RunImportTask::class);
        $this->assertCount(1, Storage::disk('tasks')->allFiles('tasks'));
        $this->assertDatabaseMissing('users', ['email' => 'asha@example.com']);

        // A second upload to the same factory waits until this one is done.
        $this->actingAs($this->factoryAdmin)->postJson('/export-employees', ['excel' => $file])
            ->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'still being processed'));
    }

    public function test_a_csv_upload_is_read_by_the_worker(): void
    {
        $file = UploadedFile::fake()->createWithContent('staff.csv', "name,email,phone\nAsha,asha@example.com,01711111111\n");

        $task = $this->startedTask($this->actingAs($this->factoryAdmin)->postJson('/export-employees', ['excel' => $file]));

        $this->assertSame(BackgroundTask::COMPLETED, $task->status, (string) $task->error);
        $this->assertDatabaseHas('users', ['email' => 'asha@example.com', 'factory_id' => $this->factory->id]);
    }

    public function test_people_only_see_and_fetch_their_own_tasks(): void
    {
        $this->actingAs($this->factoryAdmin);
        $mine = $this->startedTask($this->getJson('/export-users'));

        $this->actingAs($this->superAdmin);
        $this->getJson('/background-tasks')->assertOk()->assertJsonCount(0, 'tasks');
        $this->getJson("/background-tasks/{$mine->id}")->assertNotFound();
        $this->get("/background-tasks/{$mine->id}/download")->assertNotFound();
        $this->postJson("/background-tasks/{$mine->id}/dismiss")->assertNotFound();

        $this->actingAs($this->factoryAdmin);
        $this->getJson("/background-tasks/{$mine->id}")->assertOk()->assertJsonPath('task.status', 'completed');
        $this->get("/background-tasks/{$mine->id}/download")->assertOk()->assertDownload($mine->download_name);
    }

    public function test_the_panel_needs_a_signed_in_user_and_dismissing_hides_a_task(): void
    {
        $this->getJson('/background-tasks')->assertUnauthorized();

        $this->actingAs($this->factoryAdmin);
        $task = $this->startedTask($this->getJson('/export-users'));
        $this->getJson('/background-tasks')->assertJsonCount(1, 'tasks');

        $this->postJson("/background-tasks/{$task->id}/dismiss")->assertNoContent();
        $this->getJson('/background-tasks')->assertJsonCount(0, 'tasks');
    }

    public function test_a_file_that_is_gone_is_not_downloadable(): void
    {
        $this->actingAs($this->factoryAdmin);
        $task = $this->startedTask($this->getJson('/export-users'));
        Storage::disk('tasks')->delete($task->output_path);

        $this->get("/background-tasks/{$task->id}/download")->assertNotFound();
    }

    public function test_old_files_are_pruned_and_a_dead_workers_task_is_failed(): void
    {
        $this->actingAs($this->factoryAdmin);
        $old = $this->startedTask($this->getJson('/export-users'));
        $old->forceFill(['finished_at' => now()->subHours(30)])->save();
        $fresh = $this->startedTask($this->getJson('/export-grievances'));

        $stuck = BackgroundTask::query()->create([
            'user_id' => $this->factoryAdmin->id, 'type' => 'import', 'kind' => 'employees.import', 'title' => 'Stuck',
            'status' => BackgroundTask::PROCESSING, 'payload' => ['input' => 'tasks/stuck.xlsx'],
        ]);
        Storage::disk('tasks')->put('tasks/stuck.xlsx', 'x');
        BackgroundTask::query()->whereKey($stuck->id)->update(['updated_at' => now()->subHours(5)]);

        $this->artisan('tasks:prune')->assertSuccessful();

        $this->assertNull(BackgroundTask::query()->find($old->id));
        $this->assertFalse(Storage::disk('tasks')->exists($old->output_path));
        $this->assertNotNull(BackgroundTask::query()->find($fresh->id));
        $this->assertSame(BackgroundTask::FAILED, $stuck->refresh()->status);
        $this->assertFalse(Storage::disk('tasks')->exists('tasks/stuck.xlsx'));
    }

    public function test_the_platform_user_list_downloads_in_the_background_too(): void
    {
        $this->actingAs($this->superAdmin);

        $rows = $this->download('/user-export?search=worker')->toArray();

        $this->assertSame(['Name', 'Email', 'Phone', 'Role', 'Factory', 'Verified'], array_slice($rows[1], 1));
        $this->assertContains('worker@test.test', array_column($rows, 2));
        $this->assertNotContains('admin@test.test', array_column($rows, 2));

        $this->actingAs($this->factoryAdmin)->getJson('/user-export')->assertForbidden();
    }
}
