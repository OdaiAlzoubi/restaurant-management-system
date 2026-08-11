<?php

namespace App\Domains\Menu\Providers;

use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Menu\Models\MenuItem;
use App\Domains\Menu\Policies\MenuCategoryPolicy;
use App\Domains\Menu\Policies\MenuItemPolicy;
use App\Domains\Menu\Repositories\EloquentMenuCategoryRepository;
use App\Domains\Menu\Repositories\EloquentMenuItemRepository;
use App\Domains\Menu\Repositories\MenuCategoryRepositoryInterface;
use App\Domains\Menu\Repositories\MenuItemRepositoryInterface;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class MenuServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MenuCategoryRepositoryInterface::class, EloquentMenuCategoryRepository::class);
        $this->app->bind(MenuItemRepositoryInterface::class, EloquentMenuItemRepository::class);
    }

    public function boot(): void
    {
        Gate::policy(MenuCategory::class, MenuCategoryPolicy::class);
        Gate::policy(MenuItem::class, MenuItemPolicy::class);
    }
}
