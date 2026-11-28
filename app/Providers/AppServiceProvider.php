<?php

namespace App\Providers;

use App\Contracts\PaymentGateway;
use App\Services\Payment\MidtransGateway;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, MidtransGateway::class);
    }

    public function boot(): void
    {
        //
    }
}
