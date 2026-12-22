<?php

namespace App\Providers;

use App\Contracts\PaymentGateway;
use App\Services\MidtransGateway; // <-- sesuaikan namespace jika lokasinya beda
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, MidtransGateway::class);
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