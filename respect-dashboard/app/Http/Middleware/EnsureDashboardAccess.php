<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out anyone whose role does not (or no longer) allow the dashboard,
 * e.g. employees, or a user whose role was changed while signed in.
 */
class EnsureDashboardAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->can('dashboard.access')) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                abort(403, 'Your account cannot use the dashboard.');
            }

            return redirect()->route('login')->with('employee', 'Your account is not allowed to sign in to the dashboard.');
        }

        return $next($request);
    }
}
