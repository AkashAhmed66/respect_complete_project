<?php

namespace App\Services\Monitoring;

use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * What the machine itself reports: CPU, memory, swap, load, uptime, disk and its specification.
 *
 * Linux (the production server) is read from /proc, which costs nothing and needs no extra software. CPU use is
 * the change in /proc/stat since the previous reading (kept in the cache), so a page refreshing every 15 seconds
 * shows the average over those 15 seconds; the first reading samples for a quarter of a second.
 * Windows (development) asks PowerShell once and keeps the answer for 30 seconds, because the call is slow.
 * Anything the system does not report is null; the page then says "Not reported" instead of inventing a number.
 */
class HostReader
{
    private const CPU_SAMPLE_MICROSECONDS = 250_000;

    private const WINDOWS_CACHE_SECONDS = 30;

    /** @param string $root Prefix for /proc and /etc (tests point it at a folder of sample files). */
    public function __construct(private readonly string $root = '', private readonly ?string $family = null) {}

    /**
     * @return array{source:string, hostname:string, os:?string, kernel:?string, cpu_model:?string, cores:?int,
     *     threads:?int, cpu_percent:?float, memory_total:?int, memory_used:?int, swap_total:?int, swap_used:?int,
     *     load:?array, uptime:?int, disk_path:string, disk_total:?int, disk_used:?int}
     */
    public function read(): array
    {
        $family = $this->family ?? PHP_OS_FAMILY;
        $reading = match (true) {
            $family === 'Linux' && is_readable($this->path('/proc/meminfo')) => $this->linux(),
            $family === 'Windows' => $this->windows(),
            default => ['source' => 'none'],
        };

        return array_merge([
            'source' => 'none',
            'hostname' => (string) config('monitoring.host'),
            'os' => php_uname('s').' '.php_uname('r'),
            'kernel' => php_uname('r'),
            'cpu_model' => null,
            'cores' => null,
            'threads' => null,
            'cpu_percent' => null,
            'memory_total' => null,
            'memory_used' => null,
            'swap_total' => null,
            'swap_used' => null,
            'load' => $this->phpLoad(),
            'uptime' => null,
        ], $reading, $this->disk());
    }

    private function linux(): array
    {
        $memory = $this->meminfo();
        $cpu = $this->cpuinfo();
        $load = null;
        if (($loadavg = $this->file('/proc/loadavg')) !== null) {
            $parts = preg_split('/\s+/', trim($loadavg));
            $load = [(float) $parts[0], (float) ($parts[1] ?? 0), (float) ($parts[2] ?? 0)];
        }
        $uptime = $this->file('/proc/uptime');

        return [
            'source' => 'linux',
            'os' => $this->osRelease() ?? 'Linux',
            'cpu_model' => $cpu['model'],
            'cores' => $cpu['cores'],
            'threads' => $cpu['threads'],
            'cpu_percent' => $this->linuxCpuPercent(),
            'memory_total' => $memory['MemTotal'] ?? null,
            'memory_used' => isset($memory['MemTotal'])
                ? $memory['MemTotal'] - ($memory['MemAvailable'] ?? (($memory['MemFree'] ?? 0) + ($memory['Cached'] ?? 0) + ($memory['Buffers'] ?? 0)))
                : null,
            'swap_total' => $memory['SwapTotal'] ?? null,
            'swap_used' => isset($memory['SwapTotal']) ? $memory['SwapTotal'] - ($memory['SwapFree'] ?? 0) : null,
            'load' => $load,
            'uptime' => $uptime !== null ? (int) (float) strtok($uptime, ' ') : null,
        ];
    }

    /** Bytes, keyed by /proc/meminfo's names. */
    private function meminfo(): array
    {
        $values = [];
        foreach (explode("\n", (string) $this->file('/proc/meminfo')) as $line) {
            if (preg_match('/^(\w+):\s+(\d+)(?:\s+kB)?/', $line, $match)) {
                $values[$match[1]] = (int) $match[2] * 1024;
            }
        }

        return $values;
    }

    /** @return array{model:?string, cores:?int, threads:?int} */
    private function cpuinfo(): array
    {
        $text = (string) $this->file('/proc/cpuinfo');
        preg_match('/^model name\s*:\s*(.+)$/m', $text, $model);
        $threads = preg_match_all('/^processor\s*:/m', $text);

        // A core is one (physical id, core id) pair; virtual machines often omit them, then cores = threads.
        $cores = [];
        foreach (preg_split('/\n\s*\n/', $text) as $block) {
            if (preg_match('/^physical id\s*:\s*(\d+)/m', $block, $physical) && preg_match('/^core id\s*:\s*(\d+)/m', $block, $core)) {
                $cores[$physical[1].':'.$core[1]] = true;
            }
        }

        return [
            'model' => isset($model[1]) ? trim(preg_replace('/\s+/', ' ', $model[1])) : null,
            'cores' => $cores !== [] ? count($cores) : ($threads ?: null),
            'threads' => $threads ?: null,
        ];
    }

    private function linuxCpuPercent(): ?float
    {
        $now = $this->cpuTimes();
        if ($now === null) {
            return null;
        }

        $key = 'monitor:cpu-times:'.config('monitoring.host');
        $previous = $this->cacheGet($key);
        $this->cachePut($key, $now + ['at' => microtime(true)], 600);

        if (! is_array($previous) || $now['total'] <= $previous['total'] || microtime(true) - ($previous['at'] ?? 0) > 300) {
            usleep(self::CPU_SAMPLE_MICROSECONDS);
            $previous = $now;
            $now = $this->cpuTimes() ?? $now;
            $this->cachePut($key, $now + ['at' => microtime(true)], 600);
        }

        $total = $now['total'] - $previous['total'];
        if ($total <= 0) {
            return null;
        }

        return round(max(0, min(100, (1 - ($now['idle'] - $previous['idle']) / $total) * 100)), 1);
    }

    /** @return array{total:int, idle:int}|null */
    private function cpuTimes(): ?array
    {
        $stat = $this->file('/proc/stat');
        if ($stat === null || ! preg_match('/^cpu\s+(.+)$/m', $stat, $match)) {
            return null;
        }
        $fields = array_map('intval', preg_split('/\s+/', trim($match[1])));
        // user nice system idle iowait irq softirq steal (guest time is already inside user/nice).
        $fields = array_slice(array_pad($fields, 8, 0), 0, 8);

        return ['total' => array_sum($fields), 'idle' => $fields[3] + $fields[4]];
    }

    private function osRelease(): ?string
    {
        $text = $this->file('/etc/os-release');
        if ($text !== null && preg_match('/^PRETTY_NAME="?([^"\n]+)"?/m', $text, $match)) {
            return trim($match[1]);
        }

        return null;
    }

    private function windows(): array
    {
        $data = $this->cacheRemember('monitor:windows:'.config('monitoring.host'), self::WINDOWS_CACHE_SECONDS, function () {
            if (! $this->canRun('shell_exec')) {
                return null;
            }
            $script = '$o=Get-CimInstance Win32_OperatingSystem; $p=@(Get-CimInstance Win32_Processor); '
                .'[pscustomobject]@{total=$o.TotalVisibleMemorySize; free=$o.FreePhysicalMemory; '
                .'swapTotal=$o.SizeStoredInPagingFiles; swapFree=$o.FreeSpaceInPagingFiles; '
                .'boot=$o.LastBootUpTime.ToUniversalTime().ToString("o"); caption=$o.Caption; '
                .'cpu=($p|Measure-Object LoadPercentage -Average).Average; name=$p[0].Name; '
                .'cores=($p|Measure-Object NumberOfCores -Sum).Sum; threads=($p|Measure-Object NumberOfLogicalProcessors -Sum).Sum} '
                .'| ConvertTo-Json -Compress';
            $output = @shell_exec('powershell -NoProfile -NonInteractive -Command "'.str_replace('"', '\"', $script).'"');
            $decoded = json_decode((string) $output, true);

            return is_array($decoded) ? $decoded : null;
        });

        if (! is_array($data)) {
            return ['source' => 'windows'];
        }

        $kb = fn ($value) => $value !== null ? (int) $value * 1024 : null;
        $boot = isset($data['boot']) ? strtotime($data['boot']) : false;

        return [
            'source' => 'windows',
            'os' => $data['caption'] ?? 'Windows',
            'cpu_model' => isset($data['name']) ? trim(preg_replace('/\s+/', ' ', $data['name'])) : null,
            'cores' => isset($data['cores']) ? (int) $data['cores'] : null,
            'threads' => isset($data['threads']) ? (int) $data['threads'] : null,
            'cpu_percent' => isset($data['cpu']) ? round((float) $data['cpu'], 1) : null,
            'memory_total' => $kb($data['total'] ?? null),
            'memory_used' => isset($data['total'], $data['free']) ? $kb($data['total'] - $data['free']) : null,
            'swap_total' => $kb($data['swapTotal'] ?? null),
            'swap_used' => isset($data['swapTotal'], $data['swapFree']) ? $kb($data['swapTotal'] - $data['swapFree']) : null,
            'load' => null,
            'uptime' => $boot ? max(0, time() - $boot) : null,
        ];
    }

    /** @return array{disk_path:string, disk_total:?int, disk_used:?int} */
    private function disk(): array
    {
        $path = (string) config('monitoring.disk_path', base_path());
        $total = @disk_total_space($path);
        $free = @disk_free_space($path);

        return [
            'disk_path' => $path,
            'disk_total' => $total !== false ? (int) $total : null,
            'disk_used' => $total !== false && $free !== false ? (int) ($total - $free) : null,
        ];
    }

    private function phpLoad(): ?array
    {
        if (! function_exists('sys_getloadavg')) {
            return null;
        }
        $load = @sys_getloadavg();

        return is_array($load) ? array_map(fn ($value) => round((float) $value, 2), $load) : null;
    }

    private function canRun(string $function): bool
    {
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));

        return function_exists($function) && ! in_array($function, $disabled, true);
    }

    private function path(string $path): string
    {
        return $this->root.$path;
    }

    private function file(string $path): ?string
    {
        $full = $this->path($path);
        if (! is_readable($full)) {
            return null;
        }
        $text = @file_get_contents($full);

        return $text === false ? null : $text;
    }

    // The cache can be down (it is itself checked on the page); the readings must still work without it.

    private function cacheGet(string $key): mixed
    {
        try {
            return Cache::get($key);
        } catch (Throwable) {
            return null;
        }
    }

    private function cachePut(string $key, mixed $value, int $seconds): void
    {
        try {
            Cache::put($key, $value, $seconds);
        } catch (Throwable) {
            // Readings fall back to a short sample.
        }
    }

    private function cacheRemember(string $key, int $seconds, callable $callback): mixed
    {
        try {
            return Cache::remember($key, $seconds, $callback);
        } catch (Throwable) {
            return $callback();
        }
    }
}
