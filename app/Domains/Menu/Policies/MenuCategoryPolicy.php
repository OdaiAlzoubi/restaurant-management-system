<?php

namespace App\Domains\Menu\Policies;

use App\Domains\Menu\Models\MenuCategory;
use App\Shared\Models\User;

class MenuCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('manage-menu');
    }

    public function view(User $user, MenuCategory $category): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, MenuCategory $category): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, MenuCategory $category): bool
    {
        return $this->viewAny($user);
    }
}
