<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class PreventPostForBrands
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->roleId == 4 && !$request->isMethod('get')) {
            // Redirect or return a response if role is 3 and it's a POST request
            return response()->json(['error' => 'Forbidden: You are not allowed to post'], 403);
        }
        return $next($request);
    }
}
