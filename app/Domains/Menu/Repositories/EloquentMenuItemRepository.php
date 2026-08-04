<?php

namespace App\Domains\Menu\Repositories;

use App\Domains\Menu\Models\MenuItem;
use Illuminate\Support\Collection;

class EloquentMenuItemRepository implements MenuItemRepositoryInterface
{
    public function find(int $id): ?MenuItem
    {
        return MenuItem::find($id);
    }

    public function findForRestaurant(int $id, int $restaurantId): ?MenuItem
    {
        return MenuItem::where('id', $id)->where('restaurant_id', $restaurantId)->first();
    }

    public function activeForRestaurant(int $restaurantId): Collection
    {
        return MenuItem::where('restaurant_id', $restaurantId)
            ->where('is_available', true)
            ->with(['category', 'addons'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function itemsForCategory(int $categoryId): Collection
    {
        return MenuItem::where('menu_category_id', $categoryId)
            ->with('addons')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function create(array $attributes): MenuItem
    {
        return MenuItem::create($attributes);
    }

    public function update(MenuItem $item, array $attributes): MenuItem
    {
        $item->fill($attributes)->save();

        return $item->fresh();
    }

    public function delete(MenuItem $item): void
    {
        $item->delete();
    }

    public function toggleAvailability(MenuItem $item, bool $available): MenuItem
    {
        $item->update(['is_available' => $available]);

        return $item->fresh();
    }
}
