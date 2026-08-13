<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Menu\Models\MenuCategory;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class MoveMenuCategoryAction
{
    public function moveUp(User $actor, MenuCategory $category): void
    {
        $sibling = $this->sibling($actor, $category, 'up');

        if ($sibling === null) {
            return;
        }

        $this->swap($category, $sibling);
    }

    public function moveDown(User $actor, MenuCategory $category): void
    {
        $sibling = $this->sibling($actor, $category, 'down');

        if ($sibling === null) {
            return;
        }

        $this->swap($category, $sibling);
    }

    private function sibling(User $actor, MenuCategory $category, string $direction): ?MenuCategory
    {
        Gate::forUser($actor)->authorize('move', $category);

        return MenuCategory::query()
            ->where('restaurant_id', $category->restaurant_id)
            ->whereKeyNot($category->id)
            ->when(
                $direction === 'up',
                fn ($query) => $query->where('sort_order', '<', $category->sort_order)->orderByDesc('sort_order'),
                fn ($query) => $query->where('sort_order', '>', $category->sort_order)->orderBy('sort_order'),
            )
            ->first();
    }

    private function swap(MenuCategory $category, MenuCategory $sibling): void
    {
        DB::transaction(function () use ($category, $sibling) {
            $order = $category->sort_order;

            $category->forceFill(['sort_order' => $sibling->sort_order])->saveQuietly();
            $sibling->forceFill(['sort_order' => $order])->saveQuietly();
        });
    }
}
