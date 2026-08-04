<?php

namespace App\Domains\Menu\Services;

use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Menu\Models\MenuItem;
use App\Domains\Menu\Repositories\MenuItemRepositoryInterface;
use Illuminate\Support\Collection;

class MenuAvailabilityService
{
    public function __construct(private MenuItemRepositoryInterface $items)
    {
    }

    public function isAvailable(MenuItem $item): bool
    {
        if (! $item->is_available) {
            return false;
        }

        $category = $item->category;

        if ($category === null || ! $category->is_active) {
            return false;
        }

        return true;
    }

    public function availableItemsForRestaurant(int $restaurantId): Collection
    {
        return $this->items->activeForRestaurant($restaurantId)
            ->filter(fn (MenuItem $item) => $this->isAvailable($item))
            ->values();
    }

    public function availableCategories(MenuCategory $category): bool
    {
        return $category->is_active === true;
    }
}