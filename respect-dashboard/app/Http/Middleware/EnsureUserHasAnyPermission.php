<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `permission:a,b` lets the request through when the user holds any of the
 * listed permissions (Laravel's `can:` middleware takes exactly one).
 */
class EnsureUserHasAnyPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        abort_unless($request->user()?->canAny($permissions), 403);

        return $next($request);
    }
}
