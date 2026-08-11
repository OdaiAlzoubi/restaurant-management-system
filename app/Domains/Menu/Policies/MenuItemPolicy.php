<?php

namespace App\Domains\Menu\Policies;

use App\Domains\Menu\Models\MenuItem;
use App\Shared\Models\User;

class MenuItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('manage-menu');
    }

    public function view(User $user, MenuItem $item): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, MenuItem $item): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, MenuItem $item): bool
    {
        return $this->viewAny($user);
    }

    public function toggle(User $user, MenuItem $item): bool
    {
        return $this->viewAny($user);
    }
}
