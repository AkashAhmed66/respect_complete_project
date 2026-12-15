<?php

use App\Http\Middleware\EnsureDashboardAccess;
use App\Http\Middleware\EnsureGrievancesEnabled;
use App\Http\Middleware\EnsureUserHasAnyPermission;
use App\Http\Middleware\LocaleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(LocaleMiddleware::class);
        $middleware->alias([
            'dashboard' => EnsureDashboardAccess::class,
            'permission' => EnsureUserHasAnyPermission::class,
            'grievances' => EnsureGrievancesEnabled::class,
        ]);
        $middleware->redirectUsersTo(fn () => route('dashboard-analytics'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
