<?php

namespace App\Domains\Menu\Repositories;

use App\Domains\Menu\Models\MenuCategory;
use Illuminate\Support\Collection;

class EloquentMenuCategoryRepository implements MenuCategoryRepositoryInterface
{
    public function find(int $id): ?MenuCategory
    {
        return MenuCategory::find($id);
    }

    public function categoriesForRestaurant(int $restaurantId): Collection
    {
        return MenuCategory::where('restaurant_id', $restaurantId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function create(array $attributes): MenuCategory
    {
        return MenuCategory::create($attributes);
    }

    public function update(MenuCategory $category, array $attributes): MenuCategory
    {
        $category->fill($attributes)->save();

        return $category->fresh();
    }

    public function reorder(int $restaurantId, array $orderedIds): void
    {
        foreach (array_values($orderedIds) as $position => $id) {
            MenuCategory::where('restaurant_id', $restaurantId)
                ->where('id', (int) $id)
                ->update(['sort_order' => $position]);
        }
    }
}
