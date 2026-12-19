<?php

namespace Tests\Support;

use App\Models\BackgroundTask;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Downloads and uploads run as background tasks. The tests use the sync queue, so the worker's job has already run
 * when the request returns; these helpers then read what it produced from a fake disk.
 */
trait BackgroundTaskHelpers
{
    protected function useTaskDisk(): void
    {
        Storage::fake('tasks');
        config(['tasks.disk' => 'tasks']);
    }

    /** The task a request started (the request must have answered 202 Accepted). */
    protected function startedTask(TestResponse $response): BackgroundTask
    {
        $response->assertStatus(202)->assertJsonStructure(['message', 'task' => ['id', 'status', 'progress']]);

        return BackgroundTask::query()->findOrFail($response->json('task.id'));
    }

    /** The finished download's first sheet. */
    protected function sheetOf(BackgroundTask $task): Worksheet
    {
        $this->assertSame(BackgroundTask::COMPLETED, $task->status, 'The download did not finish: '.$task->error);
        $this->assertNotNull($task->output_path);

        return IOFactory::load(Storage::disk('tasks')->path($task->output_path))->getActiveSheet();
    }

    /** Starts a download with a JSON request and returns its finished first sheet. */
    protected function download(string $url): Worksheet
    {
        return $this->sheetOf($this->startedTask($this->getJson($url)));
    }
}
