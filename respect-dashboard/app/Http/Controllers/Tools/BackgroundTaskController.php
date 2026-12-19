<?php

namespace App\Http\Controllers\Tools;

use App\Http\Controllers\Controller;
use App\Models\BackgroundTask;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The progress panel's data: the signed-in person's own downloads and uploads, their progress, and the finished files.
 * Nobody sees anybody else's tasks.
 */
class BackgroundTaskController extends Controller
{
    /** The panel's list: this person's tasks that they have not dismissed, newest first. */
    public function index(Request $request): JsonResponse
    {
        BackgroundTask::query()->visibleTo($request->user()->id)
            ->where('created_at', '<', now()->subHours((int) config('tasks.retention_hours')))->update(['dismissed_at' => now()]);

        $tasks = BackgroundTask::query()->visibleTo($request->user()->id)->latest()->limit(8)->get();

        return response()->json(['tasks' => $tasks->map->toPanel()->values()]);
    }

    public function show(Request $request, string $task): JsonResponse
    {
        return response()->json(['task' => $this->mine($request, $task)->toPanel()]);
    }

    public function download(Request $request, string $task): StreamedResponse
    {
        $task = $this->mine($request, $task);
        $disk = Storage::disk(config('tasks.disk'));
        abort_unless($task->status === BackgroundTask::COMPLETED && $task->output_path && $disk->exists($task->output_path), 404, 'This file is no longer available. Download it again.');

        return $disk->download($task->output_path, $task->download_name ?: 'download.xlsx');
    }

    public function dismiss(Request $request, string $task): Response
    {
        $task = $this->mine($request, $task);
        // A task still running keeps running; only the panel entry goes away.
        $task->forceFill(['dismissed_at' => now()])->save();

        return response()->noContent();
    }

    private function mine(Request $request, string $id): BackgroundTask
    {
        return BackgroundTask::query()->where('user_id', $request->user()->id)->findOrFail($id);
    }
}
