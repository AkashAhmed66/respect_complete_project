<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Monitoring\ErrorRecorder;
use App\Support\Authorization\PermissionSynchronizer;
use App\Support\Tenancy\FactoryContext;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(FactoryContext::class);
    }

    public function boot(): void
    {
        $this->registerPermissions();
        $this->configureVite();

        // Errors are also kept, grouped, for the System health page (the log files are written as before).
        Event::listen(MessageLogged::class, [ErrorRecorder::class, 'handle']);
    }

    /**
     * One gate per catalogued permission, answered by the user's role.
     * Use them as `can:notices.manage`, `@can('notices.manage')`, `$user->can(...)`.
     */
    private function registerPermissions(): void
    {
        foreach (array_keys(PermissionSynchronizer::catalogue()) as $permission) {
            Gate::define($permission, fn (User $user) => $user->hasPermission($permission));
        }
    }

    private function configureVite(): void
    {
        Vite::useStyleTagAttributes(function (?string $src, string $url, ?array $chunk, ?array $manifest) {
            if ($src !== null) {
                return [
                    'class' => preg_match("/(resources\/assets\/vendor\/scss\/(rtl\/)?core)-?.*/i", $src) ? 'template-customizer-core-css' :
                              (preg_match("/(resources\/assets\/vendor\/scss\/(rtl\/)?theme)-?.*/i", $src) ? 'template-customizer-theme-css' : ''),
                ];
            }

            return [];
        });
    }
}
