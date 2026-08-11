<?php

namespace App\Domains\Orders\Providers;

use App\Domains\Orders\Events\OrderPlaced;
use App\Domains\Orders\Events\OrderStatusChanged;
use App\Domains\Orders\Listeners\LogOrderStatusAuditListener;
use App\Domains\Orders\Listeners\NotifyKitchenListener;
use App\Domains\Orders\Listeners\RecordOrderHistoryListener;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Policies\OrderPolicy;
use App\Domains\Orders\Repositories\EloquentOrderRepository;
use App\Domains\Orders\Repositories\OrderRepositoryInterface;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class OrdersServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(OrderRepositoryInterface::class, EloquentOrderRepository::class);
    }

    public function boot(): void
    {
        Gate::policy(Order::class, OrderPolicy::class);

        RateLimiter::for('place-order', function (Request $request) {
            $session = $request->attributes->get('qr_session');

            return Limit::perMinutes(10, 10)->by($session ? 'qr-'.$session->getKey() : $request->ip());
        });

        RateLimiter::for('api-polling', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));

        Event::listen(OrderPlaced::class, [RecordOrderHistoryListener::class, 'handleOrderPlaced']);
        Event::listen(OrderPlaced::class, NotifyKitchenListener::class);
        Event::listen(OrderStatusChanged::class, [RecordOrderHistoryListener::class, 'handleOrderStatusChanged']);
        Event::listen(OrderStatusChanged::class, LogOrderStatusAuditListener::class);
    }
}
