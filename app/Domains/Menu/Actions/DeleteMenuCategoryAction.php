<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Menu\Models\MenuCategory;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class DeleteMenuCategoryAction
{
    public function delete(User $actor, MenuCategory $category): void
    {
        Gate::forUser($actor)->authorize('delete', $category);

        if ($category->items()->count() > 0) {
            throw ValidationException::withMessages([
                'category' => __('Remove or reassign this category\'s items first.'),
            ]);
        }

        $category->delete();
    }
}
