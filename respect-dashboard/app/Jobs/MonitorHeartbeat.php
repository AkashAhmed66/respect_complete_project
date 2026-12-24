<?php

namespace App\Jobs;

use App\Services\Monitoring\Heartbeats;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/** A worker took a job from this queue: records the time for the System health page (see Heartbeats). */
class MonitorHeartbeat implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public function __construct(public string $name) {}

    public function handle(Heartbeats $heartbeats): void
    {
        $heartbeats->beat($this->name);
    }
}
