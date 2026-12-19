<?php

namespace App\Console\Commands;

use App\Models\BackgroundTask;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneBackgroundTasks extends Command
{
    protected $signature = 'tasks:prune';

    protected $description = 'Delete old finished downloads/uploads and their files, and fail the ones whose worker died';

    public function handle(): int
    {
        $disk = Storage::disk(config('tasks.disk'));

        // A task that has been "processing" far longer than any job may run lost its worker (killed, server restart).
        $stale = BackgroundTask::query()->active()
            ->where('updated_at', '<', now()->subMinutes((int) config('tasks.stale_after_minutes')))->get();
        foreach ($stale as $task) {
            // fail() drops the payload, so the uploaded file's name is read first.
            $input = $task->payload['input'] ?? null;
            $task->fail('This took too long and was stopped. Please try again.');
            if ($input) {
                $disk->delete($input);
            }
        }

        $old = BackgroundTask::query()->whereNotIn('status', [BackgroundTask::QUEUED, BackgroundTask::PROCESSING])
            ->where('finished_at', '<', now()->subHours((int) config('tasks.retention_hours')))->get();
        foreach ($old as $task) {
            if ($task->output_path) {
                $disk->delete($task->output_path);
            }
            $task->delete();
        }

        $this->info($stale->count().' stalled and '.$old->count().' old tasks cleaned up.');

        return self::SUCCESS;
    }
}
