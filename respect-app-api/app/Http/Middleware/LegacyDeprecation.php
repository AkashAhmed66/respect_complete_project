<?php

namespace App\Http\Middleware;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Marks the pre-v1 routes as deprecated so old clients (and monitoring) can see the sunset date. */
class LegacyDeprecation
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('Deprecation', 'true');
        $response->headers->set('Link', '</api/v1/health>; rel="successor-version"');

        $sunset = config('respect.legacy.sunset');
        if ($sunset) {
            $response->headers->set('Sunset', CarbonImmutable::parse($sunset)->toRfc7231String());
        }

        return $response;
    }
}
