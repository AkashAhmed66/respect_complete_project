<?php

namespace App\Services\Tasks;

use App\Jobs\RunExportTask;
use App\Jobs\RunImportTask;
use App\Models\BackgroundTask;
use App\Support\Tasks\QueuedExport;
use App\Support\Tasks\TaskException;
use App\Support\Tenancy\FactoryContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The one place that turns "download this" / "import this file" into a queued background task and answers at once.
 * The request does no spreadsheet work at all; a queue worker does (RunExportTask, RunImportTask), and the progress
 * panel follows it (BackgroundTaskController).
 */
class TaskLauncher
{
    public function __construct(private readonly FactoryContext $context) {}

    /**
     * Queue an Excel download.
     *
     * @param  class-string<QueuedExport>  $export
     * @param  array<string, mixed>  $args  what the export needs to rebuild itself in the worker (ids, a factory id...)
     */
    public function export(Request $request, string $kind, string $title, string $fileName, string $export, array $args, int $rows): JsonResponse|RedirectResponse
    {
        try {
            $max = (int) config('tasks.export.max_rows');
            if ($rows > $max) {
                throw new TaskException('This download has '.number_format($rows).' rows; at most '.number_format($max).' can be exported at once. Narrow it with the filters and try again.');
            }

            $task = $this->start($request, BackgroundTask::EXPORT, $kind, $title, ['export' => $export, 'args' => $args], [
                'download_name' => $fileName,
                'total_rows' => $rows,
            ]);
        } catch (TaskException $e) {
            return $this->refuse($request, $e->getMessage());
        }

        return $this->accepted($request, $task, 'Your file is being prepared. You can keep working; the progress is shown at the bottom right.');
    }

    /** Queue the reading of an uploaded spreadsheet (`$kind`: employees.import, employees.delete). */
    public function import(Request $request, string $kind, string $title, UploadedFile $file, int $factoryId): JsonResponse|RedirectResponse
    {
        try {
            // One upload of the same kind at a time per factory: two overlapping imports would race on duplicates.
            if (BackgroundTask::query()->active()->where('kind', $kind)->where('factory_id', $factoryId)->exists()) {
                throw new TaskException('An upload of this kind is still being processed for this factory. Wait for it to finish, then upload the next file.');
            }

            $extension = strtolower($file->getClientOriginalExtension() ?: 'xlsx');
            $input = 'tasks/'.Str::ulid().'-input.'.$extension;
            Storage::disk(config('tasks.disk'))->put($input, $file->get());

            $task = $this->start($request, BackgroundTask::IMPORT, $kind, $title, [
                'input' => $input,
                'factory_id' => $factoryId,
                'original_name' => $file->getClientOriginalName(),
            ], ['factory_id' => $factoryId]);
        } catch (TaskException $e) {
            return $this->refuse($request, $e->getMessage(), 'import_error');
        }

        return $this->accepted($request, $task, 'The file was uploaded and is being processed. You can keep working; the progress is shown at the bottom right.');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $columns
     */
    private function start(Request $request, string $type, string $kind, string $title, array $payload, array $columns): BackgroundTask
    {
        $user = $request->user();

        $fingerprint = sha1(json_encode([$kind, $user->id, $payload['args'] ?? $payload['factory_id'] ?? null]));
        if ($type === BackgroundTask::EXPORT) {
            // The same download asked twice while it is still running (a double click) is one task.
            $running = BackgroundTask::query()->active()->where('user_id', $user->id)->where('fingerprint', $fingerprint)->first();
            if ($running) {
                return $running;
            }
        }

        $active = BackgroundTask::query()->active()->where('user_id', $user->id)->count();
        if ($active >= (int) config('tasks.max_active_per_user')) {
            throw new TaskException('You already have '.$active.' files in progress. Wait for one to finish, then try again.');
        }

        $task = BackgroundTask::query()->create($columns + [
            'user_id' => $user->id,
            'factory_id' => $this->context->id(),
            'type' => $type,
            'kind' => $kind,
            'title' => $title,
            'status' => BackgroundTask::QUEUED,
            'stage' => 'Waiting for a free worker',
            'fingerprint' => $fingerprint,
            'payload' => $payload,
        ]);

        ($type === BackgroundTask::EXPORT ? RunExportTask::class : RunImportTask::class)::dispatch($task->id);

        return $task;
    }

    private function accepted(Request $request, BackgroundTask $task, string $message): JsonResponse|RedirectResponse
    {
        // A finished task (the sync queue used in tests runs it right away) is reported as it is.
        $task->refresh();

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'task' => $task->toPanel()], 202)
            : redirect()->back()->with('success', $message);
    }

    public function refuse(Request $request, string $message, string $flash = 'error'): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message], 422)
            : redirect()->back()->with($flash, $message);
    }
}
