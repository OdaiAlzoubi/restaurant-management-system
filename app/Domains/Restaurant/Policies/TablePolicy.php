<?php

namespace App\Domains\Restaurant\Policies;

use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;
use App\Shared\Models\User;

class TablePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('view-tables');
    }

    public function view(User $actor, DiningTable $table): bool
    {
        return $actor->can('view-tables')
            && $this->withinSameRestaurant($actor, $table)
            && $this->withinBranchScope($actor, $table);
    }

    public function create(User $actor, ?Branch $branch = null): bool
    {
        if (! $actor->can('manage-tables')) {
            return false;
        }

        if ($branch === null) {
            return true;
        }

        return $actor->restaurant_id === $branch->restaurant_id
            && ($actor->branch_id === null || $actor->branch_id === $branch->id);
    }

    public function update(User $actor, DiningTable $table): bool
    {
        return $actor->can('manage-tables')
            && $this->withinSameRestaurant($actor, $table)
            && $this->withinBranchScope($actor, $table);
    }

    public function updateStatus(User $actor, DiningTable $table): bool
    {
        return $this->update($actor, $table);
    }

    public function delete(User $actor, DiningTable $table): bool
    {
        return $this->update($actor, $table);
    }

    public function regenerate(User $actor, DiningTable $table): bool
    {
        return $actor->can('regenerate-table-qr')
            && $this->withinSameRestaurant($actor, $table)
            && $this->withinBranchScope($actor, $table);
    }

    private function withinSameRestaurant(User $actor, DiningTable $table): bool
    {
        return $table->branch !== null && $actor->restaurant_id === $table->branch->restaurant_id;
    }

    private function withinBranchScope(User $actor, DiningTable $table): bool
    {
        return $actor->branch_id === null || $actor->branch_id === $table->branch_id;
    }
}
