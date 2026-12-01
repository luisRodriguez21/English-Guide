<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Support\Content::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // En producción todo va por https, aunque el proxy no mande X-Forwarded-Proto.
        if ($this->app->environment('production')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
    }
}
