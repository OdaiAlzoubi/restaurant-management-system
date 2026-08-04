<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Menu\Models\MenuItem;
use App\Domains\Menu\Repositories\MenuItemRepositoryInterface;
use App\Domains\Menu\Services\MenuImageService;
use Illuminate\Http\UploadedFile;

class UpdateMenuItemAction
{
    public function __construct(
        private MenuItemRepositoryInterface $items,
        private MenuImageService $images,
    ) {
    }

    public function update(MenuItem $item, array $data, ?UploadedFile $image = null): MenuItem
    {
        $attributes = [
            'name' => $data['name'] ?? $item->name,
            'description' => $data['description'] ?? $item->description,
            'price' => $data['price'] ?? $item->price,
            'is_available' => $data['is_available'] ?? $item->is_available,
            'preparation_time_minutes' => array_key_exists('preparation_time_minutes', $data)
                ? $data['preparation_time_minutes']
                : $item->preparation_time_minutes,
        ];

        if (isset($data['menu_category_id'])) {
            $attributes['menu_category_id'] = $data['menu_category_id'];
        }

        if ($image !== null || ($data['remove_image'] ?? false)) {
            if (($data['remove_image'] ?? false) && $item->image_path !== null) {
                $this->images->deleteImage($item->image_path);
                $attributes['image_path'] = null;
            } elseif ($image !== null) {
                $attributes['image_path'] = $this->images->replaceImage($item, $image);
            }
        }

        return $this->items->update($item, $attributes);
    }
}