<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();
        // Reuse Laravel's session guard with an installation-specific internal name.
        // This also isolates its "remember me" cookie from other localhost apps.
        Auth::extend('aidiyat-session', function ($app, $name, array $config) {
            return $app['auth']->createSessionDriver('aidiyat_'.$name.'_'.substr(hash('sha256', $app->basePath()), 0, 12), $config);
        });
    }
}
