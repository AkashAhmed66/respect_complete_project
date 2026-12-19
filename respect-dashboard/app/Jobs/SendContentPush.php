<?php

namespace App\Jobs;

use App\Services\FirebaseService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * First half of a push to a whole audience: reads who it is for and queues one SendPushChunk per 500 devices. Quick
 * (it only reads ids and tokens), so a single worker handles any audience; the sending is spread over all workers.
 */
class SendContentPush implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /** Not retried: it may have queued some chunks already, and a retry would notify those workers twice. */
    public int $tries = 1;

    public int $timeout = 300;

    /** @param  array<string, mixed>  $item  the published item's fields (FirebaseService::snapshot()) */
    public function __construct(public readonly string $screen, public readonly array $item)
    {
        $this->onConnection(config('tasks.push.connection'));
        $this->onQueue(config('tasks.push.queue'));
    }

    public function handle(FirebaseService $firebase): void
    {
        $firebase->fanOutNotification($this->screen, (object) $this->item);
    }

    public function failed(?Throwable $e): void
    {
        Log::error('Queuing a push notification failed', ['screen' => $this->screen, 'item' => $this->item['id'] ?? null, 'error' => $e?->getMessage()]);
    }
}
