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

class CreateMenuItemAction
{
    public function __construct(private MenuItemImageService $images) {}

    public function create(User $actor, MenuItemDTO $dto, ?UploadedFile $image = null): MenuItem
    {
        Gate::forUser($actor)->authorize('create', MenuItem::class);

        $restaurantId = $actor->restaurant_id ?? $dto->restaurantId;

        if (! $this->categoryBelongsToRestaurant($dto->menuCategoryId, $restaurantId)) {
            throw ValidationException::withMessages([
                'menu_category_id' => __('The selected category is invalid for this restaurant.'),
            ]);
        }

        $imagePath = null;

        if ($image !== null) {
            $imagePath = $this->images->store($image, $restaurantId);
        }

        try {
            $item = MenuItem::create([
                'restaurant_id' => $restaurantId,
                'menu_category_id' => $dto->menuCategoryId,
                'name' => $dto->name,
                'description' => $dto->description,
                'price' => $dto->price,
                'is_active' => $dto->isActive,
                'is_available' => $dto->isAvailable,
                'sort_order' => $this->nextSortOrder($dto->menuCategoryId),
                'image_path' => $imagePath,
            ]);
        } catch (\Throwable $e) {
            if ($imagePath !== null) {
                $this->images->delete($imagePath);
            }

            throw $e;
        }

        $this->syncBranchOverrides($item, $dto->branchOverrides);

        return $item;
    }

    private function syncBranchOverrides(MenuItem $item, array $rows): void
    {
        foreach ($rows as $row) {
            $branchId = (int) $row['branch_id'];

            $price = isset($row['price_override']) && $row['price_override'] !== ''
                ? $row['price_override']
                : null;
            $available = isset($row['is_available_override'])
                ? (bool) $row['is_available_override']
                : null;

            // A row with no values means "no override" -> keep the pivot sparse (plan §7.3).
            if ($price === null && $available === null) {
                continue;
            }

            $item->branchOverrides()->updateOrCreate(
                ['menu_item_id' => $item->id, 'branch_id' => $branchId],
                ['price_override' => $price, 'is_available_override' => $available],
            );
        }
    }

    private function categoryBelongsToRestaurant(int $categoryId, int $restaurantId): bool
    {
        return MenuCategory::query()
            ->whereKey($categoryId)
            ->where('restaurant_id', $restaurantId)
            ->exists();
    }

    private function nextSortOrder(int $categoryId): int
    {
        return (int) MenuItem::query()
            ->where('menu_category_id', $categoryId)
            ->max('sort_order') + 1;
    }
}
