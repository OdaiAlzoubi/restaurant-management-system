<?php

namespace App\Domains\Menu\Repositories;

use App\Domains\Menu\Models\MenuCategory;
use Illuminate\Support\Collection;

interface MenuCategoryRepositoryInterface
{
    public function find(int $id): ?MenuCategory;

    public function categoriesForRestaurant(int $restaurantId): Collection;

    public function create(array $attributes): MenuCategory;

    public function update(MenuCategory $category, array $attributes): MenuCategory;

    public function reorder(int $restaurantId, array $orderedIds): void;
}
