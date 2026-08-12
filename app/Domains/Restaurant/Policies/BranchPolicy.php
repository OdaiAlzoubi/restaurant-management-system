<?php

namespace App\Domains\Restaurant\Policies;

use App\Domains\Restaurant\Models\Branch;
use App\Shared\Models\User;

class BranchPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('manage-branches');
    }

    public function view(User $actor, Branch $branch): bool
    {
        return $actor->can('manage-branches')
            && $actor->restaurant_id === $branch->restaurant_id;
    }

    public function create(User $actor): bool
    {
        return $actor->can('manage-branches');
    }

    public function update(User $actor, Branch $branch): bool
    {
        return $this->view($actor, $branch);
    }

    public function updateStatus(User $actor, Branch $branch): bool
    {
        return $this->view($actor, $branch);
    }
}
