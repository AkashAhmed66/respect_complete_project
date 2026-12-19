<?php

namespace App\Jobs;

use App\Services\FirebaseService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Jobs\SyncJob;
use Throwable;

/** Sends one push message to up to 500 devices through Firebase and adds the answer to the delivery's counts. */
class SendPushChunk implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /** Firebase being unreachable for a moment is retried; the devices are counted as failed only after the last try. */
    public int $tries = 3;

    public int $timeout = 120;

    /**
     * @param  array<string, mixed>  $message  the Firebase message, as json
     * @param  array<int, string>  $tokens
     */
    public function __construct(
        public readonly int $delivery,
        public readonly array $message,
        public readonly array $tokens,
    ) {
        $this->onConnection(config('tasks.push.connection'));
        $this->onQueue(config('tasks.push.queue'));
    }

    /** @return array<int, int> seconds to wait before the second and third try */
    public function backoff(): array
    {
        return [15, 60];
    }

    public function handle(FirebaseService $firebase): void
    {
        $final = $this->job instanceof SyncJob || $this->attempts() >= $this->tries;

        $firebase->sendChunk($this->delivery, $this->message, $this->tokens, $final);
    }

    /** Every attempt failed (or the worker died): these devices were not reached. */
    public function failed(?Throwable $e): void
    {
        app(FirebaseService::class)->abandonChunk($this->delivery, count($this->tokens));
    }
}
