<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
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
        // Railway terminates TLS at its edge proxy and forwards plain HTTP to
        // the container. Force https here as a backstop so asset()/@vite()
        // never emit http:// links in production, regardless of proxy trust.
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }
    }
}
