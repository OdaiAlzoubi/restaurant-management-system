<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Menu\Models\MenuItem;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

class DeleteMenuItemAction
{
    public function delete(User $actor, MenuItem $item): void
    {
        Gate::forUser($actor)->authorize('delete', $item);

        // Soft delete only; the image file is kept (plan §12.3 — the item may be
        // restored; orphan-file cleanup is deferred).
        $item->delete();
    }
}
