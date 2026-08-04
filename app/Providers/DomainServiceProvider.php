<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class DomainServiceProvider extends ServiceProvider
{
    /**
     * Registered domain service providers, resolved lazily with class_exists guards.
     */
    private array $domains = [
        \App\Domains\Auth\Providers\AuthServiceProvider::class,
        \App\Domains\Restaurant\Providers\RestaurantServiceProvider::class,
        \App\Domains\Menu\Providers\MenuServiceProvider::class,
        \App\Domains\QrSession\Providers\QRSessionServiceProvider::class,
        \App\Domains\Orders\Providers\OrdersServiceProvider::class,
        \App\Domains\Payment\Providers\PaymentServiceProvider::class,
    ];

    public function register(): void
    {
        foreach ($this->domains as $provider) {
            if (class_exists($provider)) {
                $this->app->register($provider);
            }
        }
    }

    public function boot(): void
    {
        //
    }
}
