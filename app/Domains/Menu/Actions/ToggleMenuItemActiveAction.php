<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Menu\Models\MenuItem;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

class ToggleMenuItemActiveAction
{
    public function toggle(User $actor, MenuItem $item, bool $active): MenuItem
    {
        Gate::forUser($actor)->authorize('toggleActive', $item);

        $item->update(['is_active' => $active]);

        return $item;
    }
}
