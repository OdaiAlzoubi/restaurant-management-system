<?php

namespace App\Providers;

use App\Domains\Auth\Providers\AuthServiceProvider;
use App\Domains\Auth\Providers\FortifyServiceProvider;
use App\Domains\Menu\Providers\MenuServiceProvider;
use App\Domains\Orders\Providers\OrdersServiceProvider;
use App\Domains\Payment\Providers\PaymentServiceProvider;
use App\Domains\QrSession\Providers\QRSessionServiceProvider;
use App\Domains\Restaurant\Providers\RestaurantServiceProvider;
use Illuminate\Support\ServiceProvider;

class DomainServiceProvider extends ServiceProvider
{
    /**
     * Registered domain service providers, resolved lazily with class_exists guards.
     */
    private array $domains = [
        AuthServiceProvider::class,
        FortifyServiceProvider::class,
        RestaurantServiceProvider::class,
        MenuServiceProvider::class,
        QRSessionServiceProvider::class,
        OrdersServiceProvider::class,
        PaymentServiceProvider::class,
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
