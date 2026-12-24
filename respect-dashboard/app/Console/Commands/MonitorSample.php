<?php

namespace App\Console\Commands;

use App\Services\Monitoring\Heartbeats;
use App\Services\Monitoring\Metrics;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Run every minute by the scheduler (routes/console.php). For the System health page it:
 *  - records this server's usage (CPU, memory, disk, load, connections, queue backlog),
 *  - notes that the scheduler is alive and puts a check job on each queue (Heartbeats),
 *  - once an hour, removes samples older than 30 days and errors not seen for 90 days.
 */
class MonitorSample extends Command
{
    protected $signature = 'monitor:sample {--prune : Remove old samples and errors now}';

    protected $description = 'Record server usage and check that the scheduler and queue workers are alive';

    public function handle(Metrics $metrics, Heartbeats $heartbeats): int
    {
        $heartbeats->beat('scheduler');

        try {
            $heartbeats->sendQueueChecks();
        } catch (Throwable $e) {
            $this->warn('Queue check not sent: '.$e->getMessage());
        }

        $row = $metrics->record();
        $this->line(sprintf('CPU %s%%, memory %s, disk %s, waiting jobs %s',
            $row['cpu_percent'] ?? '?',
            $row['memory_total'] ? round($row['memory_used'] / $row['memory_total'] * 100).'%' : '?',
            $row['disk_total'] ? round($row['disk_used'] / $row['disk_total'] * 100).'%' : '?',
            $row['queue_waiting'] ?? '?'));

        if ($this->option('prune') || (int) now()->format('i') === 0) {
            $samples = $metrics->prune();
            $errors = DB::table('error_events')
                ->where('last_seen_at', '<', now()->subDays(max(1, (int) config('monitoring.error_retention_days', 90))))
                ->delete();
            $this->line("Removed {$samples} old samples and {$errors} old errors.");
        }

        return self::SUCCESS;
    }
}
