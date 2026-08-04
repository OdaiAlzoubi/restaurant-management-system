<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Menu\Repositories\MenuCategoryRepositoryInterface;

class UpdateMenuCategoryAction
{
    public function __construct(private MenuCategoryRepositoryInterface $categories)
    {
    }

    public function update(MenuCategory $category, array $data): MenuCategory
    {
        $attributes = [];

        if (isset($data['name'])) {
            $attributes['name'] = $data['name'];
        }
        if (array_key_exists('description', $data)) {
            $attributes['description'] = $data['description'];
        }
        if (array_key_exists('sort_order', $data)) {
            $attributes['sort_order'] = $data['sort_order'];
        }
        if (array_key_exists('is_active', $data)) {
            $attributes['is_active'] = $data['is_active'];
        }

        return $this->categories->update($category, $attributes);
    }
}