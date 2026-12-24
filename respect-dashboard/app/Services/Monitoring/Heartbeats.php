<?php

namespace App\Services\Monitoring;

use App\Jobs\MonitorHeartbeat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Proof that the background machinery is alive.
 *  - "scheduler": written by monitor:sample, which the scheduler runs every minute.
 *  - "queue:<name>": each minute a tiny MonitorHeartbeat job is put on every queue; a worker taking it writes the
 *    time. A job still waiting after a few minutes means no worker is serving that queue. Only one check job per
 *    queue waits at a time, so a stopped worker does not let them pile up.
 */
class Heartbeats
{
    /** A check job that has waited this long is treated as lost and sent again. */
    private const RESEND_AFTER_MINUTES = 60;

    public function beat(string $name): void
    {
        DB::table('monitor_heartbeats')->upsert(
            [['name' => $name, 'host' => config('monitoring.host'), 'beat_at' => now(), 'queued_at' => null]],
            ['name'],
            ['host', 'beat_at']
        );
    }

    /** Puts a check job on each configured queue that does not already have one waiting. */
    public function sendQueueChecks(): void
    {
        foreach (config('monitoring.queues', []) as $key => $queue) {
            $row = $this->get('queue:'.$key);
            $waiting = $row?->queued_at !== null
                && ($row->beat_at === null || $row->beat_at < $row->queued_at)
                && Carbon::parse($row->queued_at)->gt(now()->subMinutes(self::RESEND_AFTER_MINUTES));
            if ($waiting) {
                continue;
            }

            DB::table('monitor_heartbeats')->upsert(
                [['name' => 'queue:'.$key, 'host' => null, 'beat_at' => $row?->beat_at, 'queued_at' => now()]],
                ['name'],
                ['queued_at']
            );
            MonitorHeartbeat::dispatch('queue:'.$key)->onConnection($queue['connection'])->onQueue($queue['queue']);
        }
    }

    public function get(string $name): ?object
    {
        return DB::table('monitor_heartbeats')->where('name', $name)->first();
    }

    /** @return array<string, object> */
    public function all(): array
    {
        return DB::table('monitor_heartbeats')->get()->keyBy('name')->all();
    }
}
