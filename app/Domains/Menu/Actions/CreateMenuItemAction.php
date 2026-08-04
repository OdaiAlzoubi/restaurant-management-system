<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Menu\Models\MenuItem;
use App\Domains\Menu\Repositories\MenuItemRepositoryInterface;
use App\Domains\Menu\Services\MenuImageService;
use Illuminate\Http\UploadedFile;

class CreateMenuItemAction
{
    public function __construct(
        private MenuItemRepositoryInterface $items,
        private MenuImageService $images,
    ) {
    }

    public function create(array $data, int $restaurantId, ?UploadedFile $image = null): MenuItem
    {
        return $this->items->create([
            'restaurant_id' => $restaurantId,
            'menu_category_id' => $data['menu_category_id'],
            'name' => $data['name'],
            'description' => $data['description'] ?? [],
            'price' => $data['price'],
            'image_path' => $this->images->storeImage($image),
            'is_available' => $data['is_available'] ?? true,
            'preparation_time_minutes' => $data['preparation_time_minutes'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
        ]);
    }
}