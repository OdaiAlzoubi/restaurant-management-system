<?php

namespace App\Domains\Restaurant\Policies;

use App\Domains\Restaurant\Models\Branch;
use App\Shared\Models\User;

class BranchPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermissionTo('manage-branches');
    }

    public function create(User $actor): bool
    {
        return $actor->hasPermissionTo('manage-branches');
    }

    public function update(User $actor, Branch $branch): bool
    {
        return $actor->hasPermissionTo('manage-branches');
    }

    public function delete(User $actor, Branch $branch): bool
    {
        return $actor->hasPermissionTo('manage-branches');
    }
}
