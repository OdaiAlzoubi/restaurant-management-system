<?php

namespace App\Domains\Restaurant\Policies;

use App\Domains\Restaurant\Models\DiningTable;
use App\Shared\Models\User;

class TablePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermissionTo('manage-tables');
    }

    public function view(User $actor, DiningTable $table): bool
    {
        return $actor->hasPermissionTo('manage-tables');
    }

    public function create(User $actor): bool
    {
        return $actor->hasPermissionTo('manage-tables');
    }

    public function update(User $actor, DiningTable $table): bool
    {
        return $actor->hasPermissionTo('manage-tables');
    }

    public function delete(User $actor, DiningTable $table): bool
    {
        return $actor->hasPermissionTo('manage-tables');
    }

    public function regenerate(User $actor, DiningTable $table): bool
    {
        if (! $actor->hasPermissionTo('manage-tables')) {
            return false;
        }

        return $actor->hasRole('super_admin') || $actor->hasRole('admin');
    }
}
