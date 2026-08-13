<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Menu\DTOs\MenuItemDTO;
use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Menu\Models\MenuItem;
use App\Domains\Menu\Services\MenuItemImageService;
use App\Shared\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UpdateMenuItemAction
{
    public function __construct(private MenuItemImageService $images) {}

    public function update(
        User $actor,
        MenuItem $item,
        MenuItemDTO $dto,
        ?UploadedFile $image = null,
        bool $removeImage = false,
    ): MenuItem {
        Gate::forUser($actor)->authorize('update', $item);

        $restaurantId = $actor->restaurant_id ?? $dto->restaurantId;

        if ($dto->menuCategoryId !== $item->menu_category_id
            && ! $this->categoryBelongsToRestaurant($dto->menuCategoryId, $restaurantId)) {
            throw ValidationException::withMessages([
                'menu_category_id' => __('The selected category is invalid for this restaurant.'),
            ]);
        }

        $item->update([
            'menu_category_id' => $dto->menuCategoryId,
            'name' => $dto->name,
            'description' => $dto->description,
            'price' => $dto->price,
            'is_active' => $dto->isActive,
            'is_available' => $dto->isAvailable,
        ]);

        if ($image !== null) {
            $this->images->replace($item, $image, $restaurantId);
        } elseif ($removeImage) {
            $this->images->remove($item);
        }

        $this->syncBranchOverrides($item, $dto->branchOverrides, $restaurantId);

        return $item;
    }

    private function syncBranchOverrides(MenuItem $item, array $rows, int $restaurantId): void
    {
        $submitted = [];

        foreach ($rows as $row) {
            $branchId = (int) $row['branch_id'];

            $submitted[] = $branchId;

            $price = isset($row['price_override']) && $row['price_override'] !== ''
                ? $row['price_override']
                : null;
            $available = isset($row['is_available_override'])
                ? (bool) $row['is_available_override']
                : null;

            // A row with no values means "no override" -> keep the pivot sparse (plan §7.3).
            if ($price === null && $available === null) {
                $item->branchOverrides()->where('branch_id', $branchId)->delete();

                continue;
            }

            $item->branchOverrides()->updateOrCreate(
                ['menu_item_id' => $item->id, 'branch_id' => $branchId],
                ['price_override' => $price, 'is_available_override' => $available],
            );
        }

        $item->branchOverrides()
            ->whereNotIn('branch_id', $submitted)
            ->delete();
    }

    private function categoryBelongsToRestaurant(int $categoryId, int $restaurantId): bool
    {
        return MenuCategory::query()
            ->whereKey($categoryId)
            ->where('restaurant_id', $restaurantId)
            ->exists();
    }
}
