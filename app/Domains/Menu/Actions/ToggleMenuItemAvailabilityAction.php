<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Menu\Models\MenuItem;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

class ToggleMenuItemAvailabilityAction
{
    public function toggle(User $actor, MenuItem $item, bool $available): MenuItem
    {
        Gate::forUser($actor)->authorize('toggleAvailability', $item);

        $item->update(['is_available' => $available]);

        return $item;
    }
}
