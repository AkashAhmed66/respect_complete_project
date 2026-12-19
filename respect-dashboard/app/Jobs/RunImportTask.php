<?php

namespace App\Jobs;

use App\Imports\EmployeeImporter;
use App\Imports\EmployeeRemover;
use App\Models\BackgroundTask;
use App\Support\Tasks\TaskProgress;
use App\Support\Tasks\Worker;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Throwable;

/** Reads an uploaded Excel/CSV file in the background and keeps the person's progress bar moving. */
class RunImportTask implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Never retried: an import is all-or-nothing, and the person can simply upload the file again. */
    public int $tries = 1;

    public int $timeout;

    public bool $failOnTimeout = true;

    public function __construct(public readonly string $taskId)
    {
        $this->timeout = (int) config('tasks.files.timeout');
        $this->onConnection(config('tasks.files.connection'));
        $this->onQueue(config('tasks.files.queue'));
    }

    public function handle(): void
    {
        $task = BackgroundTask::query()->find($this->taskId);
        if ($task === null || $task->isFinished()) {
            return;
        }

        Worker::allowMemory(config('tasks.files.memory'));
        $task->markProcessing('Preparing the file');
        $progress = new TaskProgress($task);
        $progress->stage('Preparing the file', 1);
        $input = $task->payload['input'] ?? null;

        try {
            match ($task->kind) {
                'employees.import' => app(EmployeeImporter::class)->run($task, $progress),
                'employees.delete' => app(EmployeeRemover::class)->run($task, $progress),
                default => throw new InvalidArgumentException('Unknown import.'),
            };
        } catch (Throwable $e) {
            report($e);
            if ($task->fresh()?->isActive()) {
                $task->fail(Worker::messageFor($e, 'The file could not be read or contains invalid data. Nothing was changed.'));
            }
        } finally {
            if (is_string($input)) {
                Storage::disk(config('tasks.disk'))->delete($input);
            }
        }
    }

    public function failed(?Throwable $e): void
    {
        $task = BackgroundTask::query()->find($this->taskId);
        if ($task !== null && $task->isActive()) {
            $task->fail('The file took too long or the server ran out of memory. Nothing was changed. Try a smaller file.');
        }
    }
}
