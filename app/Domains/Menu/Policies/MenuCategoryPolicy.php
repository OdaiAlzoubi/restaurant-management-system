<?php

namespace App\Domains\Menu\Policies;

use App\Domains\Menu\Models\MenuCategory;
use App\Shared\Models\User;

class MenuCategoryPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('view-menu');
    }

    public function view(User $actor, MenuCategory $category): bool
    {
        return $actor->can('view-menu') && $actor->restaurant_id === $category->restaurant_id;
    }

    public function create(User $actor): bool
    {
        return $actor->can('manage-menu');
    }

    public function update(User $actor, MenuCategory $category): bool
    {
        return $actor->can('manage-menu') && $actor->restaurant_id === $category->restaurant_id;
    }

    public function delete(User $actor, MenuCategory $category): bool
    {
        return $actor->can('manage-menu') && $actor->restaurant_id === $category->restaurant_id;
    }

    public function move(User $actor, MenuCategory $category): bool
    {
        return $actor->can('manage-menu') && $actor->restaurant_id === $category->restaurant_id;
    }
}
