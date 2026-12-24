<?php

namespace App\Services\Monitoring;

use Illuminate\Support\Facades\DB;
use Throwable;

/** The machine's specification, the software it runs, and the size of the database. */
class ServerProfile
{
    /** @return array<string, list<array{0:string,1:string}>> section => rows */
    public function specification(array $host): array
    {
        $cpu = $host['cpu_model'] ?? null;
        $threads = $host['threads'] ?? null;
        $cores = $host['cores'] ?? null;
        $opcache = function_exists('opcache_get_status') && @opcache_get_status(false);

        return [
            'Server' => [
                ['Name', (string) $host['hostname']],
                ['Operating system', (string) ($host['os'] ?? '—')],
                ['Kernel', (string) ($host['kernel'] ?? '—')],
                ['Processor', $cpu ?? 'Not reported'],
                ['Cores', $cores ? $cores.' cores'.($threads && $threads !== $cores ? ', '.$threads.' threads' : '') : 'Not reported'],
                ['Memory', Format::bytes($host['memory_total'] ?? null)],
                ['Swap', $host['swap_total'] ? Format::bytes($host['swap_total']) : 'None'],
                ['Disk', Format::bytes($host['disk_total'] ?? null)],
                ['Running for', isset($host['uptime']) ? Format::duration($host['uptime']) : 'Not reported'],
            ],
            'Software' => [
                ['PHP', PHP_VERSION.' ('.PHP_SAPI.')'],
                ['Laravel', app()->version()],
                ['Database', $this->databaseVersion()],
                ['Web server', (string) (request()->server('SERVER_SOFTWARE') ?: '—')],
                ['Environment', app()->environment().(config('app.debug') ? ', debug on' : '')],
                ['Time zone', (string) config('app.timezone')],
                ['Queue / cache', config('queue.default').' / '.config('cache.default')],
            ],
            'PHP limits' => [
                ['Memory limit', (string) ini_get('memory_limit')],
                ['Largest upload', (string) ini_get('upload_max_filesize')],
                ['Largest form post', (string) ini_get('post_max_size')],
                ['Time limit', ((int) ini_get('max_execution_time')) > 0 ? ini_get('max_execution_time').' s' : 'None'],
                ['OPcache', $opcache ? 'On' : 'Off'],
            ],
        ];
    }

    /** @return list<array{name:string, loaded:bool}> */
    public function extensions(): array
    {
        return array_map(fn ($ext) => ['name' => $ext, 'loaded' => extension_loaded($ext)], ConfigAudit::EXTENSIONS);
    }

    /** @return array{size:?int, tables:?int, rows:?int, largest:list<array{name:string, rows:int, size:int}>} */
    public function database(): array
    {
        try {
            $schema = DB::getDatabaseName();
            $tables = DB::table('information_schema.TABLES')
                ->where('TABLE_SCHEMA', $schema)
                ->select('TABLE_NAME as name', 'TABLE_ROWS as rows')
                ->selectRaw('COALESCE(DATA_LENGTH, 0) + COALESCE(INDEX_LENGTH, 0) AS size')
                ->orderByDesc('size')
                ->get();

            return [
                'name' => $schema,
                'size' => (int) $tables->sum('size'),
                'tables' => $tables->count(),
                'rows' => (int) $tables->sum('rows'),
                'largest' => $tables->take(6)->map(fn ($t) => ['name' => $t->name, 'rows' => (int) $t->rows, 'size' => (int) $t->size])->all(),
            ];
        } catch (Throwable) {
            return ['name' => null, 'size' => null, 'tables' => null, 'rows' => null, 'largest' => []];
        }
    }

    private function databaseVersion(): string
    {
        try {
            $version = (string) DB::selectOne('select version() as v')->v;

            return explode('-', $version)[0].(str_contains(strtolower($version), 'mariadb') ? ' (MariaDB)' : ' (MySQL)');
        } catch (Throwable) {
            return 'Not reachable';
        }
    }
}
