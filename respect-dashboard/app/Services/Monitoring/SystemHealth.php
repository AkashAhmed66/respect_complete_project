<?php

namespace App\Services\Monitoring;

use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Everything the System health page refreshes every 15 seconds: the machine's usage, each service's check, open
 * errors and failed jobs, and one overall verdict naming whatever needs attention.
 */
class SystemHealth
{
    private const RANK = [ServiceChecks::OK => 0, ServiceChecks::OFF => 0, ServiceChecks::WARN => 1, ServiceChecks::FAIL => 2];

    public function __construct(private readonly HostReader $host, private readonly ServiceChecks $checks) {}

    public function live(): array
    {
        $host = $this->host->read();
        $resources = $this->resources($host);
        $checks = $this->checks->run();
        $errors = $this->errorSummary();
        $failed = $this->failedJobCount();

        $problems = [];
        foreach ($resources as $resource) {
            if (in_array($resource['status'], [ServiceChecks::WARN, ServiceChecks::FAIL], true)) {
                $problems[] = ['status' => $resource['status'], 'text' => $resource['problem']];
            }
        }
        foreach ($checks as $check) {
            if (in_array($check['status'], [ServiceChecks::WARN, ServiceChecks::FAIL], true)) {
                $problems[] = ['status' => $check['status'], 'text' => $check['label'].': '.$check['summary']];
            }
        }
        if ($failed > 0) {
            $problems[] = ['status' => ServiceChecks::WARN, 'text' => $failed.' background '.($failed === 1 ? 'job has' : 'jobs have').' failed'];
        }
        usort($problems, fn ($a, $b) => self::RANK[$b['status']] <=> self::RANK[$a['status']]);

        $worst = $problems === [] ? ServiceChecks::OK : $problems[0]['status'];

        return [
            'checked_at' => now()->toIso8601String(),
            'status' => $worst,
            'headline' => match ($worst) {
                ServiceChecks::FAIL => 'Something is down',
                ServiceChecks::WARN => 'Working, with '.count($problems).' '.(count($problems) === 1 ? 'thing' : 'things').' to look at',
                default => 'All systems working',
            },
            'problems' => $problems,
            'host' => [
                'name' => $host['hostname'],
                'os' => $host['os'],
                'source' => $host['source'],
                'threads' => $host['threads'],
            ],
            'resources' => $resources,
            'checks' => $checks,
            'errors' => $errors,
            'failed_jobs' => $failed,
        ];
    }

    /** CPU, memory, disk, load and uptime with a status against the thresholds in config/monitoring.php. */
    public function resources(array $host): array
    {
        $limits = config('monitoring.thresholds');
        $percent = fn (?int $used, ?int $total) => $used !== null && $total ? round($used / $total * 100, 1) : null;
        $grade = function (?float $value, array $limit) {
            if ($value === null) {
                return ServiceChecks::OFF;
            }

            return $value >= $limit[1] ? ServiceChecks::FAIL : ($value >= $limit[0] ? ServiceChecks::WARN : ServiceChecks::OK);
        };

        $memory = $percent($host['memory_used'], $host['memory_total']);
        $disk = $percent($host['disk_used'], $host['disk_total']);
        $swap = $percent($host['swap_used'], $host['swap_total']);
        $threads = $host['threads'] ?: null;
        $load = $host['load'];
        $perThread = $load !== null && $threads ? round($load[0] / $threads, 2) : null;

        return [
            'cpu' => [
                'value' => $host['cpu_percent'],
                'status' => $grade($host['cpu_percent'], $limits['cpu']),
                'detail' => $threads ? $threads.' threads'.($host['cpu_model'] ? ' · '.$host['cpu_model'] : '') : ($host['cpu_model'] ?? 'Not reported'),
                'problem' => 'Processor at '.$host['cpu_percent'].'%',
            ],
            'memory' => [
                'value' => $memory,
                'status' => $grade($memory, $limits['memory']),
                'used' => $host['memory_used'],
                'total' => $host['memory_total'],
                'detail' => $memory !== null ? Format::bytes($host['memory_used']).' of '.Format::bytes($host['memory_total']) : 'Not reported',
                'swap' => $swap,
                'swap_detail' => $host['swap_total'] ? Format::bytes($host['swap_used']).' of '.Format::bytes($host['swap_total']).' swap' : null,
                'problem' => 'Memory '.$memory.'% used',
            ],
            'disk' => [
                'value' => $disk,
                'status' => $grade($disk, $limits['disk']),
                'used' => $host['disk_used'],
                'total' => $host['disk_total'],
                'detail' => $disk !== null ? Format::bytes($host['disk_total'] - $host['disk_used']).' free of '.Format::bytes($host['disk_total']) : 'Not reported',
                'problem' => 'Disk '.$disk.'% full',
            ],
            'load' => [
                'value' => $load[0] ?? null,
                'values' => $load,
                'per_thread' => $perThread,
                'status' => $grade($perThread, $limits['load']),
                'detail' => $load !== null ? '5 min '.$load[1].' · 15 min '.$load[2].($threads ? ' · '.$threads.' threads' : '') : 'Not reported on this system',
                'problem' => 'Load '.($load[0] ?? '').' on '.$threads.' threads',
            ],
            'uptime' => [
                'value' => $host['uptime'],
                'status' => $host['uptime'] !== null && $host['uptime'] < 600 ? ServiceChecks::WARN : ServiceChecks::OK,
                'detail' => $host['uptime'] !== null ? 'Since '.now()->subSeconds($host['uptime'])->setTimezone((string) config('app.timezone'))->format('j M Y, H:i') : 'Not reported',
                'text' => $host['uptime'] !== null ? Format::duration($host['uptime']) : '—',
                'problem' => 'The server restarted '.($host['uptime'] !== null ? Format::duration($host['uptime']) : '').' ago',
            ],
        ];
    }

    private function errorSummary(): array
    {
        try {
            $open = DB::table('error_events')->whereNull('resolved_at');

            return [
                'open' => (clone $open)->count(),
                'seen_24h' => DB::table('error_events')->where('last_seen_at', '>=', now()->subDay())->count(),
                'new_24h' => DB::table('error_events')->where('first_seen_at', '>=', now()->subDay())->count(),
                'latest' => (clone $open)->max('last_seen_at'),
            ];
        } catch (Throwable) {
            return ['open' => null, 'seen_24h' => null, 'new_24h' => null, 'latest' => null];
        }
    }

    private function failedJobCount(): int
    {
        try {
            return DB::table('failed_jobs')->count();
        } catch (Throwable) {
            return 0;
        }
    }
}
