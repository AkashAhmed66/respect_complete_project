<?php

namespace App\Jobs;

use App\Models\BackgroundTask;
use App\Support\Tasks\QueuedExport;
use App\Support\Tasks\TaskProgress;
use App\Support\Tasks\Worker;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use InvalidArgumentException;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

/** Builds one Excel download in the background and keeps the person's progress bar moving. */
class RunExportTask implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** A file is never started twice: a half-written one is worse than asking the person to press Download again. */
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

        try {
            $payload = $task->payload ?? [];
            $class = $payload['export'] ?? '';
            if (! is_string($class) || ! is_subclass_of($class, QueuedExport::class)) {
                throw new InvalidArgumentException('Unknown export.');
            }

            /** @var QueuedExport $export */
            $export = $class::fromPayload($payload['args'] ?? []);
            $export->reportTo($progress);

            $path = 'tasks/'.$task->id.'.xlsx';
            Worker::quietly(fn () => Excel::store($export, $path, config('tasks.disk')));

            $progress->settle();
            $rows = $progress->done();
            $progress->stage('Finishing the file', 98);
            $task->complete(['rows' => $rows], $path, 'Ready to download');
        } catch (Throwable $e) {
            report($e);
            $task->fail(Worker::messageFor($e, 'The file could not be generated. Please try again; if it keeps failing, tell your administrator.'));
        }
    }

    /** The worker was killed (timeout, out of memory) before handle() could say so. */
    public function failed(?Throwable $e): void
    {
        $task = BackgroundTask::query()->find($this->taskId);
        if ($task !== null && $task->isActive()) {
            $task->fail('The file took too long or the server ran out of memory. Try again with fewer rows (use the filters).');
        }
    }
}
