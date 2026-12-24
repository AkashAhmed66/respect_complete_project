<?php

namespace App\Http\Controllers\Tools;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Monitoring\ConfigAudit;
use App\Services\Monitoring\HostReader;
use App\Services\Monitoring\Metrics;
use App\Services\Monitoring\ServerProfile;
use App\Services\Monitoring\SystemHealth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * System health: the server's usage, the state of every service, errors from the dashboard and the API, and failed
 * background jobs. The page refreshes itself from live() every 15 seconds. Who sees it is set per role on the Roles
 * page: `system.monitor` opens it; `system.manage` also allows resolving errors and retrying or deleting failed jobs.
 */
class SystemHealthController extends Controller
{
    private const ERRORS_PER_PAGE = 10;

    public function page(SystemHealth $health, HostReader $host, ServerProfile $profile, ConfigAudit $audit, Metrics $metrics): View
    {
        $reading = $host->read();

        return view('content.system.system-health', [
            'live' => $health->live(),
            'history' => $metrics->history('24h'),
            'spark' => $metrics->history('1h'),
            'specification' => $profile->specification($reading),
            'extensions' => $profile->extensions(),
            'database' => $profile->database(),
            'findings' => $audit->findings(),
            'canManage' => (bool) request()->user()?->can('system.manage'),
        ]);
    }

    public function live(SystemHealth $health): JsonResponse
    {
        return response()->json($health->live());
    }

    public function history(Request $request, Metrics $metrics): JsonResponse
    {
        $range = (string) $request->query('range', '24h');

        return response()->json($metrics->history(array_key_exists($range, Metrics::RANGES) ? $range : '24h'));
    }

    public function errors(Request $request): JsonResponse
    {
        $status = (string) $request->query('status', 'open');
        $app = (string) $request->query('app', '');
        $search = trim((string) $request->query('q', ''));

        $query = DB::table('error_events')
            ->when($status === 'open', fn ($q) => $q->whereNull('resolved_at'))
            ->when($status === 'resolved', fn ($q) => $q->whereNotNull('resolved_at'))
            ->when(in_array($app, ['dashboard', 'api'], true), fn ($q) => $q->where('app', $app))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($w) => $w->where('message', 'like', $like)->orWhere('type', 'like', $like)->orWhere('file', 'like', $like)->orWhere('url', 'like', $like));
            });

        $total = (clone $query)->count();
        $page = max(1, min((int) $request->query('page', 1), max(1, (int) ceil($total / self::ERRORS_PER_PAGE))));
        $rows = $query->orderByDesc('last_seen_at')
            ->forPage($page, self::ERRORS_PER_PAGE)
            ->get(['id', 'app', 'level', 'type', 'message', 'file', 'line', 'url', 'occurrences', 'first_seen_at', 'last_seen_at', 'resolved_at']);

        return response()->json([
            'data' => $rows->map(fn ($row) => [
                'id' => $row->id,
                'app' => $row->app,
                'level' => $row->level,
                'type' => class_basename($row->type),
                'message' => Str::limit($row->message, 220),
                'where' => $row->file ? $row->file.':'.$row->line : ($row->url ? Str::limit($row->url, 90) : null),
                'occurrences' => (int) $row->occurrences,
                'first_seen' => $this->iso($row->first_seen_at),
                'last_seen' => $this->iso($row->last_seen_at),
                'resolved' => $row->resolved_at !== null,
            ])->all(),
            'total' => $total,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / self::ERRORS_PER_PAGE)),
            'per_page' => self::ERRORS_PER_PAGE,
        ]);
    }

    public function error(int $id): JsonResponse
    {
        $row = DB::table('error_events')->where('id', $id)->first();
        abort_if($row === null, 404);
        $user = $row->user_id ? User::query()->find($row->user_id, ['id', 'name', 'email']) : null;

        return response()->json([
            'id' => $row->id,
            'app' => $row->app,
            'level' => $row->level,
            'type' => $row->type,
            'message' => $row->message,
            'file' => $row->file,
            'line' => $row->line,
            'url' => $row->url,
            'method' => $row->method,
            'request_id' => $row->request_id,
            'user' => $user ? $user->name.' (#'.$user->id.')' : ($row->user_id ? '#'.$row->user_id : null),
            'trace' => $row->trace,
            'occurrences' => (int) $row->occurrences,
            'first_seen' => $this->iso($row->first_seen_at),
            'last_seen' => $this->iso($row->last_seen_at),
            'resolved_at' => $this->iso($row->resolved_at),
        ]);
    }

    public function resolve(int $id): JsonResponse
    {
        $updated = DB::table('error_events')->where('id', $id)->whereNull('resolved_at')->update(['resolved_at' => now()]);

        return response()->json(['resolved' => $updated]);
    }

    public function reopen(int $id): JsonResponse
    {
        $updated = DB::table('error_events')->where('id', $id)->update(['resolved_at' => null]);

        return response()->json(['reopened' => $updated]);
    }

    public function resolveAll(Request $request): JsonResponse
    {
        $app = (string) $request->input('app', '');
        $updated = DB::table('error_events')
            ->whereNull('resolved_at')
            ->when(in_array($app, ['dashboard', 'api'], true), fn ($q) => $q->where('app', $app))
            ->update(['resolved_at' => now()]);

        return response()->json(['resolved' => $updated]);
    }

    public function failedJobs(): JsonResponse
    {
        $rows = DB::table('failed_jobs')->orderByDesc('failed_at')->limit(50)->get();

        return response()->json([
            'total' => DB::table('failed_jobs')->count(),
            'data' => $rows->map(function ($row) {
                $payload = json_decode((string) $row->payload, true) ?: [];
                $first = trim(strtok((string) $row->exception, "\n") ?: '');

                return [
                    'uuid' => $row->uuid,
                    'job' => class_basename((string) ($payload['displayName'] ?? 'Job')),
                    'queue' => $row->queue,
                    'connection' => $row->connection,
                    'error' => Str::limit(str_replace(base_path().DIRECTORY_SEPARATOR, '', $first), 260),
                    'failed_at' => $this->iso($row->failed_at),
                ];
            })->all(),
        ]);
    }

    public function retryJob(string $uuid): JsonResponse
    {
        abort_unless(DB::table('failed_jobs')->where('uuid', $uuid)->exists(), 404);
        Artisan::call('queue:retry', ['id' => [$uuid]]);

        return response()->json(['retried' => 1]);
    }

    public function forgetJob(string $uuid): JsonResponse
    {
        abort_unless(DB::table('failed_jobs')->where('uuid', $uuid)->exists(), 404);
        Artisan::call('queue:forget', ['id' => $uuid]);

        return response()->json(['deleted' => 1]);
    }

    public function flushJobs(): JsonResponse
    {
        $count = DB::table('failed_jobs')->count();
        Artisan::call('queue:flush');

        return response()->json(['deleted' => $count]);
    }

    private function iso(?string $time): ?string
    {
        return $time ? Carbon::parse($time)->toIso8601String() : null;
    }
}
