<?php

namespace App\Providers;

use App\Services\Monitoring\ErrorRecorder;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Catch N+1 queries and typos in development/tests instead of in production.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventAccessingMissingAttributes(! $this->app->isProduction());

        $this->registerRateLimiters();

        // Errors are also kept, grouped, for the dashboard's System health page (the log is written as before).
        Event::listen(MessageLogged::class, [ErrorRecorder::class, 'handle']);
    }

    private function registerRateLimiters(): void
    {
        // Login: slow down guessing per identifier+IP, and cap per IP overall.
        RateLimiter::for('login', function (Request $request) {
            $identifier = strtolower((string) $request->input('identifier', ''));

            return [
                Limit::perMinute(config('respect.rate_limits.login'))->by('login|'.$identifier.'|'.$request->ip()),
                Limit::perMinute(60)->by('login-ip|'.$request->ip()),
            ];
        });

        // Authenticated traffic is limited per user, not per IP (many workers share a factory NAT).
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(config('respect.rate_limits.api'))->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });

        RateLimiter::for('uploads', function (Request $request) {
            return Limit::perMinute(config('respect.rate_limits.uploads'))->by('upload|'.($request->user()?->getAuthIdentifier() ?: $request->ip()));
        });

        // Legacy routes cannot be tied to a user, so they are limited per IP.
        RateLimiter::for('legacy', fn (Request $request) => Limit::perMinute(config('respect.rate_limits.legacy'))->by('legacy|'.$request->ip()));
    }
}
