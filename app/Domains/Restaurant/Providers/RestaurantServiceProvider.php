<?php

namespace App\Domains\Restaurant\Providers;

use App\Domains\Restaurant\Events\TableQrRegenerated;
use App\Domains\Restaurant\Listeners\LogTableQrAuditListener;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Models\Restaurant;
use App\Domains\Restaurant\Policies\BranchPolicy;
use App\Domains\Restaurant\Policies\RestaurantPolicy;
use App\Domains\Restaurant\Policies\TablePolicy;
use App\Domains\Restaurant\Repositories\BranchRepositoryInterface;
use App\Domains\Restaurant\Repositories\EloquentBranchRepository;
use App\Domains\Restaurant\Repositories\EloquentTableRepository;
use App\Domains\Restaurant\Repositories\TableRepositoryInterface;
use App\Domains\Restaurant\Services\QrCodeGeneratorService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class RestaurantServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(BranchRepositoryInterface::class, EloquentBranchRepository::class);
        $this->app->bind(TableRepositoryInterface::class, EloquentTableRepository::class);
        $this->app->singleton(QrCodeGeneratorService::class);
    }

    public function boot(): void
    {
        Gate::policy(Branch::class, BranchPolicy::class);
        Gate::policy(DiningTable::class, TablePolicy::class);
        Gate::policy(Restaurant::class, RestaurantPolicy::class);

        Event::listen(TableQrRegenerated::class, LogTableQrAuditListener::class);

        View::composer('layouts.app', function ($view) {
            $view->with('navFirstBranchId', Branch::query()->orderBy('id')->value('id'));
        });
    }
}
