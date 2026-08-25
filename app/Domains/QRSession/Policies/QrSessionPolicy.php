<?php

namespace App\Domains\QrSession\Policies;

use App\Domains\QrSession\Models\QrSession;
use App\Shared\Models\User;

class QrSessionPolicy
{
    public function view(User $actor, QrSession $session): bool
    {
        return $actor->can('view-tables')
            && $this->withinSameRestaurant($actor, $session)
            && $this->withinBranchScope($actor, $session);
    }

    public function close(User $actor, QrSession $session): bool
    {
        return $actor->can('manage-tables')
            && $this->withinSameRestaurant($actor, $session)
            && $this->withinBranchScope($actor, $session);
    }

    private function withinSameRestaurant(User $actor, QrSession $session): bool
    {
        return $actor->restaurant_id === $session->restaurant_id;
    }

    private function withinBranchScope(User $actor, QrSession $session): bool
    {
        return $actor->branch_id === null || $actor->branch_id === $session->branch_id;
    }
}
