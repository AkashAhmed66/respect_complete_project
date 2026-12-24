<?php

namespace App\Services\Monitoring;

use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The per-minute samples behind the usage charts (`server_metrics`): writing one, reading them back averaged over
 * time buckets, and removing old ones.
 */
class Metrics
{
    /** Range => [length in seconds, bucket in seconds]. Each range gives 60 to 168 points. */
    public const RANGES = [
        '1h' => [3600, 60],
        '24h' => [86400, 900],
        '7d' => [604800, 3600],
        '30d' => [2592000, 14400],
    ];

    public function __construct(private readonly HostReader $host, private readonly QueueStats $queues) {}

    public function record(): array
    {
        $reading = $this->host->read();
        $load = $reading['load'];

        $row = [
            'host' => config('monitoring.host'),
            'recorded_at' => now(),
            'cpu_percent' => $reading['cpu_percent'],
            'memory_used' => $reading['memory_used'],
            'memory_total' => $reading['memory_total'],
            'swap_used' => $reading['swap_used'],
            'swap_total' => $reading['swap_total'],
            'disk_used' => $reading['disk_used'],
            'disk_total' => $reading['disk_total'],
            'load_1' => $load[0] ?? null,
            'load_5' => $load[1] ?? null,
            'load_15' => $load[2] ?? null,
            'db_connections' => $this->dbConnections(),
            'queue_waiting' => $this->queues->totalWaiting(),
            'failed_jobs' => $this->failedJobs(),
        ];
        DB::table('server_metrics')->insert($row);

        return $row;
    }

    public function prune(): int
    {
        return DB::table('server_metrics')
            ->where('recorded_at', '<', now()->subDays(max(1, (int) config('monitoring.retention_days', 30))))
            ->delete();
    }

    /**
     * Averages per bucket for one server. Times are Unix milliseconds (what the charts use).
     *
     * @return array{range:string, bucket:int, points:array<int, array<string, mixed>>, peaks:array<string, ?float>}
     */
    public function history(string $range, ?string $host = null): array
    {
        [$length, $bucket] = self::RANGES[$range] ?? self::RANGES['24h'];
        $host ??= (string) config('monitoring.host');

        // Times are measured from "now" as the application writes it, so the result does not depend on the
        // database's own time zone setting.
        $now = now();
        $rows = DB::table('server_metrics')
            ->where('host', $host)
            ->where('recorded_at', '>=', now()->subSeconds($length))
            ->selectRaw('FLOOR((? + TIMESTAMPDIFF(SECOND, ?, recorded_at)) / ?) AS slot', [$now->getTimestamp(), $now->format('Y-m-d H:i:s'), $bucket])
            ->selectRaw('AVG(cpu_percent) AS cpu, MAX(cpu_percent) AS cpu_max')
            ->selectRaw('AVG(memory_used / NULLIF(memory_total, 0)) * 100 AS memory')
            ->selectRaw('AVG(disk_used / NULLIF(disk_total, 0)) * 100 AS disk')
            ->selectRaw('AVG(load_1) AS load_1, AVG(db_connections) AS db, MAX(queue_waiting) AS queue')
            ->groupBy('slot')
            ->orderBy('slot')
            ->get();

        $round = fn ($value, $places = 1) => $value === null ? null : round((float) $value, $places);
        $points = $rows->map(fn ($row) => [
            't' => (int) $row->slot * $bucket * 1000,
            'cpu' => $round($row->cpu),
            'memory' => $round($row->memory),
            'disk' => $round($row->disk),
            'load' => $round($row->load_1, 2),
            'db' => $round($row->db, 0),
            'queue' => $row->queue === null ? null : (int) $row->queue,
        ])->values()->all();

        $peaks = DB::table('server_metrics')
            ->where('host', $host)
            ->where('recorded_at', '>=', now()->subSeconds($length))
            ->selectRaw('MAX(cpu_percent) AS cpu, AVG(cpu_percent) AS cpu_avg')
            ->selectRaw('MAX(memory_used / NULLIF(memory_total, 0)) * 100 AS memory, AVG(memory_used / NULLIF(memory_total, 0)) * 100 AS memory_avg')
            ->selectRaw('MAX(queue_waiting) AS queue, MAX(db_connections) AS db, COUNT(*) AS samples')
            ->first();

        return [
            'range' => array_key_exists($range, self::RANGES) ? $range : '24h',
            'bucket' => $bucket,
            'from' => now()->subSeconds($length)->getTimestampMs(),
            'to' => now()->getTimestampMs(),
            'points' => $points,
            'peaks' => [
                'cpu' => $round($peaks->cpu ?? null),
                'cpu_avg' => $round($peaks->cpu_avg ?? null),
                'memory' => $round($peaks->memory ?? null),
                'memory_avg' => $round($peaks->memory_avg ?? null),
                'queue' => isset($peaks->queue) ? (int) $peaks->queue : null,
                'db' => isset($peaks->db) ? (int) $peaks->db : null,
                'samples' => (int) ($peaks->samples ?? 0),
            ],
        ];
    }

    private function dbConnections(): ?int
    {
        try {
            $row = DB::selectOne("SHOW GLOBAL STATUS LIKE 'Threads_connected'");

            return $row ? (int) $row->Value : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function failedJobs(): ?int
    {
        try {
            return DB::table('failed_jobs')->count();
        } catch (Throwable) {
            return null;
        }
    }
}
