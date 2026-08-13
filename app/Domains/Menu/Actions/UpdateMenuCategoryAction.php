<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Menu\DTOs\MenuCategoryDTO;
use App\Domains\Menu\Models\MenuCategory;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

class UpdateMenuCategoryAction
{
    public function update(User $actor, MenuCategory $category, MenuCategoryDTO $dto): MenuCategory
    {
        Gate::forUser($actor)->authorize('update', $category);

        $category->update([
            'name' => $dto->name,
            'description' => $dto->description,
            'is_active' => $dto->isActive,
        ]);

        return $category;
    }
}
