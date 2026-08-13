<?php

namespace App\Domains\Menu\Policies;

use App\Domains\Menu\Models\MenuItem;
use App\Shared\Models\User;

class MenuItemPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('view-menu');
    }

    public function view(User $actor, MenuItem $item): bool
    {
        return $actor->can('view-menu') && $actor->restaurant_id === $item->restaurant_id;
    }

    public function create(User $actor): bool
    {
        return $actor->can('manage-menu');
    }

    public function update(User $actor, MenuItem $item): bool
    {
        return $actor->can('manage-menu') && $actor->restaurant_id === $item->restaurant_id;
    }

    public function delete(User $actor, MenuItem $item): bool
    {
        return $actor->can('manage-menu') && $actor->restaurant_id === $item->restaurant_id;
    }

    public function move(User $actor, MenuItem $item): bool
    {
        return $actor->can('manage-menu') && $actor->restaurant_id === $item->restaurant_id;
    }

    public function toggleActive(User $actor, MenuItem $item): bool
    {
        return $actor->can('manage-menu') && $actor->restaurant_id === $item->restaurant_id;
    }

    public function toggleAvailability(User $actor, MenuItem $item): bool
    {
        return $actor->can('manage-menu') && $actor->restaurant_id === $item->restaurant_id;
    }
}
