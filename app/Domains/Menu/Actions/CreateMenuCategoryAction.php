<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Menu\Repositories\MenuCategoryRepositoryInterface;

class CreateMenuCategoryAction
{
    public function __construct(private MenuCategoryRepositoryInterface $categories)
    {
    }

    public function create(array $data, int $restaurantId): MenuCategory
    {
        return $this->categories->create([
            'restaurant_id' => $restaurantId,
            'name' => $data['name'],
            'description' => $data['description'] ?? [],
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }
}