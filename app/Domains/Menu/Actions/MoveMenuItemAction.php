<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Menu\Models\MenuItem;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class MoveMenuItemAction
{
    public function moveUp(User $actor, MenuItem $item): void
    {
        $sibling = $this->sibling($actor, $item, 'up');

        if ($sibling === null) {
            return;
        }

        $this->swap($item, $sibling);
    }

    public function moveDown(User $actor, MenuItem $item): void
    {
        $sibling = $this->sibling($actor, $item, 'down');

        if ($sibling === null) {
            return;
        }

        $this->swap($item, $sibling);
    }

    private function sibling(User $actor, MenuItem $item, string $direction): ?MenuItem
    {
        Gate::forUser($actor)->authorize('move', $item);

        return MenuItem::query()
            ->where('menu_category_id', $item->menu_category_id)
            ->whereKeyNot($item->id)
            ->when(
                $direction === 'up',
                fn ($query) => $query->where('sort_order', '<', $item->sort_order)->orderByDesc('sort_order'),
                fn ($query) => $query->where('sort_order', '>', $item->sort_order)->orderBy('sort_order'),
            )
            ->first();
    }

    private function swap(MenuItem $item, MenuItem $sibling): void
    {
        DB::transaction(function () use ($item, $sibling) {
            $order = $item->sort_order;

            $item->forceFill(['sort_order' => $sibling->sort_order])->saveQuietly();
            $sibling->forceFill(['sort_order' => $order])->saveQuietly();
        });
    }
}
