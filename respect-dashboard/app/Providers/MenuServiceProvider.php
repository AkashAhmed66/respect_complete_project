<?php

namespace App\Providers;

use App\Support\Navigation\Menu;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class MenuServiceProvider extends ServiceProvider
{
    /** Shares the signed-in user's menu with the layouts (vertical and horizontal use the same items). */
    public function boot(): void
    {
        View::composer('layouts.sections.menu.*', function ($view) {
            $menu = app(Menu::class)->for(auth()->user());
            $view->with('menuData', [$menu, $menu]);
        });
    }
}
