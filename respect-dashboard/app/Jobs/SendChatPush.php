<?php

namespace App\Jobs;

use App\Services\FirebaseService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/** Tells one worker that the factory replied to their grievance. */
class SendChatPush implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    /** @param  array<string, mixed>  $ticket  the grievance's fields (FirebaseService::snapshot()) */
    public function __construct(public readonly string $screen, public readonly array $ticket)
    {
        $this->onConnection(config('tasks.push.connection'));
        $this->onQueue(config('tasks.push.queue'));
    }

    /** @return array<int, int> */
    public function backoff(): array
    {
        return [10, 60];
    }

    public function handle(FirebaseService $firebase): void
    {
        $firebase->deliverChat($this->screen, (object) $this->ticket);
    }
}
