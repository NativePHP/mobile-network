<?php

namespace Native\Mobile\Providers;

use Illuminate\Support\ServiceProvider;
use NativePHP\Network\Network;

class NetworkServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Network::class, function () {
            return new Network;
        });
    }
}
