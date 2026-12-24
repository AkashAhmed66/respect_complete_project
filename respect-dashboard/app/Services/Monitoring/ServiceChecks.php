<?php

namespace App\Services\Monitoring;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * One real test per part of the system the dashboard and the app depend on. Each answers with a status
 * (ok, warn, fail, or off when the part is not set up here), a one-line summary and a few facts.
 */
class ServiceChecks
{
    public const OK = 'ok';

    public const WARN = 'warn';

    public const FAIL = 'fail';

    public const OFF = 'off';

    public function __construct(private readonly Heartbeats $heartbeats, private readonly QueueStats $queues) {}

    /** @return list<array{key:string, label:string, icon:string, status:string, summary:string, facts:list<array{0:string,1:string}>}> */
    public function run(): array
    {
        $beats = $this->safe(fn () => $this->heartbeats->all(), []);
        $checks = [$this->database(), $this->cache(), $this->api()];
        foreach ($this->queues->all() as $key => $queue) {
            $checks[] = $this->queue($key, $queue, $beats['queue:'.$key] ?? null);
        }
        $checks[] = $this->scheduler($beats['scheduler'] ?? null);
        $checks[] = $this->firebase();
        $checks[] = $this->storage();
        $checks[] = $this->certificate();

        return $checks;
    }

    private function database(): array
    {
        try {
            $started = microtime(true);
            DB::select('select 1');
            $ms = (microtime(true) - $started) * 1000;

            $status = collect(DB::select("SHOW GLOBAL STATUS WHERE Variable_name IN ('Threads_connected', 'Uptime', 'Slow_queries')"))
                ->pluck('Value', 'Variable_name');
            $max = (int) (DB::selectOne("SHOW VARIABLES LIKE 'max_connections'")->Value ?? 0);
            $connected = (int) ($status['Threads_connected'] ?? 0);
            $share = $max > 0 ? $connected / $max * 100 : 0;
            $version = (string) (DB::selectOne('select version() as v')->v ?? '');

            return $this->result('database', 'Database', 'ri-database-2-line',
                $share >= 90 ? self::FAIL : ($share >= 75 || $ms > 250 ? self::WARN : self::OK),
                $share >= 75 ? "{$connected} of {$max} connections in use" : 'Answering in '.$this->ms($ms),
                [
                    ['Response', $this->ms($ms)],
                    ['Connections', $connected.' of '.$max],
                    ['Version', Str::before($version, '-').(str_contains(strtolower($version), 'mariadb') ? ' MariaDB' : ' MySQL')],
                    ['Running for', isset($status['Uptime']) ? Format::duration((int) $status['Uptime']) : '—'],
                    ['Slow queries', isset($status['Slow_queries']) ? number_format((int) $status['Slow_queries']) : '—'],
                ]);
        } catch (Throwable $e) {
            return $this->result('database', 'Database', 'ri-database-2-line', self::FAIL, 'Cannot connect: '.Str::limit($e->getMessage(), 120), []);
        }
    }

    private function cache(): array
    {
        $store = (string) config('cache.default');
        try {
            $key = 'monitor:probe:'.Str::random(8);
            $started = microtime(true);
            Cache::put($key, 'ok', 10);
            $ok = Cache::get($key) === 'ok';
            Cache::forget($key);
            $ms = (microtime(true) - $started) * 1000;

            return $this->result('cache', 'Cache', 'ri-flashlight-line', $ok ? ($ms > 250 ? self::WARN : self::OK) : self::FAIL,
                $ok ? 'Saved and read back in '.$this->ms($ms) : 'A value saved to the cache could not be read back',
                [['Store', $store], ['Round trip', $this->ms($ms)]]);
        } catch (Throwable $e) {
            return $this->result('cache', 'Cache', 'ri-flashlight-line', self::FAIL, 'Not working: '.Str::limit($e->getMessage(), 120), [['Store', $store]]);
        }
    }

    private function api(): array
    {
        $url = config('monitoring.api_health_url');
        if (! $url) {
            return $this->result('api', 'App API', 'ri-smartphone-line', self::OFF,
                'Not set up here. Set MONITOR_API_HEALTH_URL to the API\'s /api/v1/health address.', []);
        }

        try {
            $started = microtime(true);
            $response = Http::timeout(4)->connectTimeout(3)->acceptJson()->get($url);
            $ms = (microtime(true) - $started) * 1000;
            $body = $response->json() ?? [];
            $parts = collect($body['checks'] ?? [])->map(fn ($value, $name) => [ucfirst((string) $name), $value === 'ok' ? 'Working' : 'Failing'])->values()->all();
            $healthy = $response->successful() && ($body['status'] ?? null) === 'ok';
            $degraded = collect($body['checks'] ?? [])->contains(fn ($value) => $value !== 'ok');

            return $this->result('api', 'App API', 'ri-smartphone-line',
                ! $healthy ? self::FAIL : ($degraded || $ms > 1500 ? self::WARN : self::OK),
                $healthy ? 'Answering in '.$this->ms($ms) : 'Answered '.$response->status().($degraded ? ': part of it is failing' : ''),
                array_merge([['Response', $this->ms($ms)], ['Address', parse_url($url, PHP_URL_HOST) ?: $url]], $parts));
        } catch (Throwable $e) {
            return $this->result('api', 'App API', 'ri-smartphone-line', self::FAIL,
                'Not reachable: '.Str::limit($e->getMessage(), 120), [['Address', parse_url($url, PHP_URL_HOST) ?: $url]]);
        }
    }

    private function queue(string $key, array $queue, ?object $beat): array
    {
        $stale = (int) config('monitoring.worker_stale_minutes', 3);
        $facts = [
            ['Waiting', $queue['waiting'] === null ? '—' : number_format($queue['waiting'])],
            ['Running now', $queue['running'] === null ? '—' : number_format($queue['running'])],
            ['Oldest waiting', $queue['oldest_seconds'] === null ? '—' : Format::duration($queue['oldest_seconds'])],
            ['Last job taken', $beat?->beat_at ? Format::ago($beat->beat_at) : 'Never'],
        ];

        if (in_array($queue['driver'], [null, 'sync', 'null'], true)) {
            return $this->result('queue:'.$key, $queue['label'], 'ri-stack-line', self::WARN,
                'Jobs run inside the web request ('.($queue['driver'] ?? 'no').' connection): '.$queue['purpose'].' slow pages down', []);
        }

        $waitingSince = $beat?->queued_at && (! $beat->beat_at || $beat->beat_at < $beat->queued_at) ? Carbon::parse($beat->queued_at) : null;
        $busy = ($queue['running'] ?? 0) > 0;

        if ($beat === null || $beat->queued_at === null && $beat->beat_at === null) {
            [$status, $summary] = [self::WARN, 'Not checked yet: the check runs every minute with the scheduler'];
        } elseif ($waitingSince && $waitingSince->lt(now()->subMinutes($stale))) {
            [$status, $summary] = $busy
                ? [self::WARN, 'Busy: every worker is on a long job; others wait '.Format::duration($waitingSince->diffInSeconds(now()))]
                : [self::FAIL, 'No worker has taken a job for '.Format::duration($waitingSince->diffInSeconds(now())).'. '.$queue['purpose'].' are on hold'];
        } elseif ($beat->beat_at === null) {
            [$status, $summary] = [self::WARN, 'Waiting for a worker to take the first check job'];
        } elseif (Carbon::parse($beat->beat_at)->lt(now()->subMinutes($stale + 2))) {
            [$status, $summary] = [self::WARN, 'Last job taken '.Format::ago($beat->beat_at).'; checking again'];
        } elseif (($queue['oldest_seconds'] ?? 0) > 300) {
            [$status, $summary] = [self::WARN, 'Falling behind: the oldest job has waited '.Format::duration($queue['oldest_seconds'])];
        } else {
            [$status, $summary] = [self::OK, 'Worker active, last job taken '.Format::ago($beat->beat_at)];
        }

        return $this->result('queue:'.$key, $queue['label'], 'ri-stack-line', $status, $summary,
            array_merge([['Handles', $queue['purpose']]], $facts));
    }

    private function scheduler(?object $beat): array
    {
        if (! $beat?->beat_at) {
            return $this->result('scheduler', 'Scheduler', 'ri-timer-line', self::FAIL,
                'Has not run on this server. Add the cron line from docs/QUEUE-WORKERS.md', [['Last run', 'Never']]);
        }
        $age = Carbon::parse($beat->beat_at)->diffInSeconds(now());

        return $this->result('scheduler', 'Scheduler', 'ri-timer-line', $age > 180 ? self::FAIL : ($age > 90 ? self::WARN : self::OK),
            match (true) {
                $age > 180 => 'Stopped '.Format::duration((int) $age).' ago: topic sync and clean-up are not running',
                $age > 90 => 'Late: last ran '.Format::duration((int) $age).' ago, it should run every minute',
                default => 'Running every minute',
            },
            [['Last run', Format::ago($beat->beat_at)], ['Server', (string) ($beat->host ?? '—')]]);
    }

    private function firebase(): array
    {
        $path = (string) config('services.firebase.credentials');
        $key = is_readable($path) ? json_decode((string) @file_get_contents($path), true) : null;
        $project = is_array($key) ? ($key['project_id'] ?? null) : null;

        $day = $this->safe(fn () => DB::table('push_deliveries')
            ->where('created_at', '>=', now()->subDay())
            ->selectRaw('COUNT(*) AS sends, COALESCE(SUM(recipients), 0) AS recipients, COALESCE(SUM(sent), 0) AS sent, COALESCE(SUM(failed), 0) AS failed')
            ->first(), null);
        $sent = (int) ($day->sent ?? 0);
        $failed = (int) ($day->failed ?? 0);
        $rate = $sent + $failed > 0 ? round($sent / ($sent + $failed) * 100, 1) : null;

        if (! $project) {
            return $this->result('firebase', 'Firebase push', 'ri-fire-line', self::FAIL,
                is_readable($path) ? 'The key file is not a Firebase service-account key' : 'Key file missing: pushes to the app cannot be sent',
                [['Key file', basename($path)]]);
        }

        return $this->result('firebase', 'Firebase push', 'ri-fire-line', $rate !== null && $rate < 80 ? self::WARN : self::OK,
            $rate === null ? 'Key in place; nothing sent in the last 24 hours' : $rate.'% of pushes delivered in the last 24 hours',
            [
                ['Project', $project],
                ['Sends (24h)', number_format((int) ($day->sends ?? 0))],
                ['Delivered', number_format($sent)],
                ['Failed', number_format($failed)],
            ]);
    }

    private function storage(): array
    {
        $folders = [
            'Logs' => storage_path('logs'),
            'Cache files' => storage_path('framework/cache'),
            'Sessions' => storage_path('framework/sessions'),
            'Uploads' => storage_path('app'),
        ];
        $facts = [];
        $broken = [];
        foreach ($folders as $label => $folder) {
            $ok = is_dir($folder) && is_writable($folder);
            $facts[] = [$label, $ok ? 'Writable' : 'Not writable'];
            if (! $ok) {
                $broken[] = strtolower($label);
            }
        }
        $logSize = $this->safe(fn () => collect(glob(storage_path('logs/*.log')) ?: [])->sum(fn ($file) => (int) @filesize($file)), 0);
        $facts[] = ['Log files', Format::bytes($logSize)];

        return $this->result('storage', 'Storage folders', 'ri-folder-3-line', $broken === [] ? self::OK : self::FAIL,
            $broken === [] ? 'Every folder the dashboard writes to is writable' : 'Cannot write to: '.implode(', ', $broken), $facts);
    }

    private function certificate(): array
    {
        $url = (string) config('app.url');
        $host = parse_url($url, PHP_URL_HOST);
        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! $host) {
            $production = app()->environment('production');

            return $this->result('ssl', 'SSL certificate', 'ri-lock-line', $production ? self::WARN : self::OFF,
                $production ? 'The dashboard address (APP_URL) is plain http: sign-ins travel unencrypted' : 'Not used: this copy runs on plain http', [['Address', $url]]);
        }

        $expires = $this->safe(fn () => Cache::remember('monitor:ssl:'.$host, 21600, function () use ($host) {
            $context = stream_context_create(['ssl' => ['capture_peer_cert' => true, 'verify_peer' => false, 'verify_peer_name' => false, 'SNI_enabled' => true, 'peer_name' => $host]]);
            $client = @stream_socket_client("ssl://{$host}:443", $errno, $error, 5, STREAM_CLIENT_CONNECT, $context);
            if (! $client) {
                return null;
            }
            $cert = openssl_x509_parse(stream_context_get_params($client)['options']['ssl']['peer_certificate'] ?? '');
            fclose($client);

            return $cert ? ['to' => $cert['validTo_time_t'] ?? null, 'issuer' => $cert['issuer']['O'] ?? ($cert['issuer']['CN'] ?? null)] : null;
        }), null);

        if (! is_array($expires) || ! $expires['to']) {
            return $this->result('ssl', 'SSL certificate', 'ri-lock-line', self::WARN, 'Could not read the certificate of '.$host, [['Address', $host]]);
        }
        $days = (int) floor(($expires['to'] - time()) / 86400);

        return $this->result('ssl', 'SSL certificate', 'ri-lock-line', $days < 7 ? self::FAIL : ($days < 21 ? self::WARN : self::OK),
            $days < 0 ? 'Expired '.abs($days).' days ago' : 'Valid for '.$days.' more days',
            [['Address', $host], ['Expires', date('j M Y', $expires['to'])], ['Issued by', (string) ($expires['issuer'] ?? '—')]]);
    }

    private function result(string $key, string $label, string $icon, string $status, string $summary, array $facts): array
    {
        return compact('key', 'label', 'icon', 'status', 'summary', 'facts');
    }

    private function ms(float $ms): string
    {
        return $ms < 1 ? '<1 ms' : number_format($ms, $ms < 10 ? 1 : 0).' ms';
    }

    private function safe(callable $probe, mixed $fallback): mixed
    {
        try {
            return $probe();
        } catch (Throwable) {
            return $fallback;
        }
    }
}
