<?php

namespace App\Services\Monitoring;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Throwable;

/** How many jobs wait on each of the dashboard's queues, and (database queues) how long the oldest has waited. */
class QueueStats
{
    /**
     * @return array<string, array{label:string, purpose:string, queue:string, connection:string, driver:?string,
     *     waiting:?int, running:?int, oldest_seconds:?int}>
     */
    public function all(): array
    {
        $result = [];
        foreach (config('monitoring.queues', []) as $key => $queue) {
            $result[$key] = $this->one($queue);
        }

        return $result;
    }

    public function totalWaiting(): ?int
    {
        $total = null;
        foreach ($this->all() as $queue) {
            if ($queue['waiting'] !== null) {
                $total = ($total ?? 0) + $queue['waiting'];
            }
        }

        return $total;
    }

    private function one(array $queue): array
    {
        $driver = config('queue.connections.'.$queue['connection'].'.driver');
        $stats = [
            'label' => $queue['label'],
            'purpose' => $queue['purpose'],
            'queue' => $queue['queue'],
            'connection' => $queue['connection'],
            'driver' => $driver,
            'waiting' => null,
            'running' => null,
            'oldest_seconds' => null,
        ];

        try {
            if ($driver === 'database') {
                $table = config('queue.connections.'.$queue['connection'].'.table', 'jobs');
                $row = DB::connection(config('queue.connections.'.$queue['connection'].'.connection'))
                    ->table($table)
                    ->where('queue', $queue['queue'])
                    ->selectRaw('SUM(CASE WHEN reserved_at IS NULL THEN 1 ELSE 0 END) AS waiting')
                    ->selectRaw('SUM(CASE WHEN reserved_at IS NULL THEN 0 ELSE 1 END) AS running')
                    ->selectRaw('MIN(CASE WHEN reserved_at IS NULL AND available_at <= ? THEN available_at END) AS oldest', [time()])
                    ->first();
                $stats['waiting'] = (int) ($row->waiting ?? 0);
                $stats['running'] = (int) ($row->running ?? 0);
                $stats['oldest_seconds'] = $row->oldest !== null ? max(0, time() - (int) $row->oldest) : null;
            } elseif ($driver !== null && $driver !== 'sync' && $driver !== 'null') {
                $stats['waiting'] = Queue::connection($queue['connection'])->size($queue['queue']);
            }
        } catch (Throwable) {
            // Reported as unknown; the database check on the page says why.
        }

        return $stats;
    }
}
