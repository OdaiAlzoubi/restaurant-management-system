<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Menu\DTOs\MenuCategoryDTO;
use App\Domains\Menu\Models\MenuCategory;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

class CreateMenuCategoryAction
{
    public function create(User $actor, MenuCategoryDTO $dto): MenuCategory
    {
        Gate::forUser($actor)->authorize('create', MenuCategory::class);

        $restaurantId = $actor->restaurant_id ?? $dto->restaurantId;

        return MenuCategory::create([
            'restaurant_id' => $restaurantId,
            'name' => $dto->name,
            'description' => $dto->description,
            'sort_order' => $this->nextSortOrder($restaurantId),
            'is_active' => $dto->isActive,
        ]);
    }

    private function nextSortOrder(int $restaurantId): int
    {
        return (int) MenuCategory::query()
            ->where('restaurant_id', $restaurantId)
            ->max('sort_order') + 1;
    }
}
