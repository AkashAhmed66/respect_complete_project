<?php

namespace App\Services\Monitoring;

use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Keeps every error the API logs in `error_events` (app = "api"), grouped: the same error from the same place is one
 * row whose count goes up, so a thousand repeats do not bury anything. The table belongs to the dashboard, which
 * shows these next to its own errors on its System health page (respect-dashboard ErrorRecorder is the twin of this).
 *
 * Recording must never cause trouble of its own: it runs inside the logger, so a failure here (the database being
 * the thing that is down, say) is swallowed, and an error raised while recording is not recorded again.
 * The log files are written as before either way.
 */
class ErrorRecorder
{
    public const APP = 'api';

    /** The dashboard's table (respect-dashboard migration 2026_12_25_000000). */
    protected const TABLE = 'error_events';

    private const LEVELS = ['error', 'critical', 'alert', 'emergency'];

    private const MAX_MESSAGE = 2000;

    private const MAX_TRACE = 12000;

    private static bool $recording = false;

    /** Exceptions already counted: one reported twice (a handler calling report() again) still counts once. */
    private static ?\WeakMap $seen = null;

    public function handle(MessageLogged $event): void
    {
        if (! in_array($event->level, self::LEVELS, true)) {
            return;
        }

        $exception = $event->context['exception'] ?? null;
        if ($exception instanceof Throwable) {
            self::$seen ??= new \WeakMap;
            if (isset(self::$seen[$exception])) {
                return;
            }
            self::$seen[$exception] = true;
        }
        $this->record($event->level, (string) $event->message, $exception instanceof Throwable ? $exception : null);
    }

    public function record(string $level, string $message, ?Throwable $exception = null): void
    {
        if (self::$recording) {
            return;
        }
        self::$recording = true;

        try {
            $this->store($level, $message, $exception);
        } catch (Throwable) {
            // Never let the error log break the request that is reporting an error.
        } finally {
            self::$recording = false;
        }
    }

    private function store(string $level, string $message, ?Throwable $exception): void
    {
        $type = $exception ? $exception::class : 'Log message';
        $text = $exception ? ($exception->getMessage() ?: $message) : $message;
        $file = $exception ? $this->relative($exception->getFile()) : null;
        $line = $exception?->getLine();
        $now = now();

        [$url, $method, $requestId, $userId] = $this->where();

        $row = [
            'app' => static::APP,
            'fingerprint' => sha1(implode('|', [$type, $file, $line, $this->normalise($text)])),
            'level' => $level,
            'type' => Str::limit($type, 250, ''),
            'message' => Str::limit($text !== '' ? $text : '(no message)', self::MAX_MESSAGE),
            'file' => $file !== null ? Str::limit($file, 500, '') : null,
            'line' => $line,
            'url' => $url !== null ? Str::limit($url, 1000, '') : null,
            'method' => $method,
            'request_id' => $requestId,
            'user_id' => $userId,
            'trace' => $exception ? Str::limit($this->relative($exception->getTraceAsString()), self::MAX_TRACE) : null,
            'occurrences' => 1,
            'first_seen_at' => $now,
            'last_seen_at' => $now,
            'resolved_at' => null,
        ];

        // A repeat raises the count, brings a resolved error back, and keeps the latest details.
        DB::table(static::TABLE)->upsert([$row], ['app', 'fingerprint'], [
            'occurrences' => DB::raw('occurrences + 1'),
            'last_seen_at' => $now,
            'resolved_at' => null,
            'level' => $level,
            'message' => $row['message'],
            'url' => $row['url'],
            'method' => $row['method'],
            'request_id' => $row['request_id'],
            'user_id' => $row['user_id'],
            'trace' => $row['trace'],
        ]);
    }

    /** @return array{0:?string, 1:?string, 2:?string, 3:?int} */
    private function where(): array
    {
        // A request that reached a route is a web request, even inside a console process (tests, Octane).
        $routed = app()->bound('request') && request()->route() !== null;
        if (app()->runningInConsole() && ! $routed) {
            $argv = array_slice($_SERVER['argv'] ?? [], 1);

            return [$argv !== [] ? 'php artisan '.implode(' ', $argv) : 'console', 'CLI', null, null];
        }

        try {
            $request = request();
            $requestId = $request->attributes->get('request_id') ?? $request->headers->get('X-Request-Id');

            return [
                $request->fullUrl(),
                $request->method(),
                $requestId !== null ? Str::limit((string) $requestId, 64, '') : null,
                $request->user()?->getAuthIdentifier(),
            ];
        } catch (Throwable) {
            return [null, null, null, null];
        }
    }

    /** Numbers, ids and quoted values vary between repeats of the same error; they must not split the group. */
    private function normalise(string $message): string
    {
        $message = preg_replace("/'[^']*'|\"[^\"]*\"/", '?', $message) ?? $message;
        $message = preg_replace('/\b[0-9a-f]{8,}\b/i', '?', $message) ?? $message;

        return preg_replace('/\d+/', '?', $message) ?? $message;
    }

    private function relative(string $text): string
    {
        return str_replace([base_path().DIRECTORY_SEPARATOR, base_path().'/'], '', $text);
    }
}
