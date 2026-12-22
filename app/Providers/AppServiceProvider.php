<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (
            app()->environment('production') ||
            request()->isSecure() ||
            request()->header('x-forwarded-proto') === 'https'
        ) {
            URL::forceScheme('https');
        } else {
            URL::forceScheme('http');
        }
    }
}