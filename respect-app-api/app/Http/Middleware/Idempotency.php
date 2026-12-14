<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Makes create-style POSTs safe to retry on flaky mobile networks.
 *
 * If the client sends `Idempotency-Key`, the first response (per user + route + key) is stored and replayed
 * for repeats of the same key for 24 h instead of creating a duplicate. If the cache is unavailable the
 * request simply proceeds – availability wins over de-duplication.
 */
class Idempotency
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->headers->get('Idempotency-Key');
        if (! $key || ! $request->isMethod('POST') || ! preg_match('/^[A-Za-z0-9._:-]{8,100}$/', $key)) {
            return $next($request);
        }

        $ttl = (int) config('respect.idempotency_ttl');
        $owner = $request->user()?->getAuthIdentifier() ?? $request->ip();
        $base = 'idem:'.sha1($owner.'|'.$request->route()?->getName().'|'.$request->path().'|'.$key);

        try {
            $stored = Cache::get($base.':result');
            if (is_array($stored)) {
                return response($stored['body'], $stored['status'], ['Content-Type' => 'application/json', 'Idempotency-Replayed' => 'true']);
            }

            if (! Cache::add($base.':lock', 1, 60)) {
                throw ApiException::conflict('idempotency_in_progress', 'A request with this Idempotency-Key is still being processed.');
            }
        } catch (ApiException $e) {
            throw $e;
        } catch (Throwable) {
            return $next($request);
        }

        try {
            $response = $next($request);

            if ($response->isSuccessful()) {
                Cache::put($base.':result', ['status' => $response->getStatusCode(), 'body' => $response->getContent()], $ttl);
            }

            return $response;
        } finally {
            try {
                Cache::forget($base.':lock');
            } catch (Throwable) {
                // ignore: the lock expires on its own
            }
        }
    }
}
