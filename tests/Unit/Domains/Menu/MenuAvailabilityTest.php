<?php

use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Menu\Models\MenuItem;
use App\Domains\Menu\Services\MenuAvailabilityService;

function rmsMenuItem(array $overrides = []): MenuItem
{
    $category = MenuCategory::factory()->create(['is_active' => true]);

    return MenuItem::factory()->create(array_merge([
        'menu_category_id' => $category->id,
        'is_available' => true,
    ], $overrides));
}

it('considers an item available when it and its category are active', function () {
    $service = app(MenuAvailabilityService::class);

    expect($service->isAvailable(rmsMenuItem()))->toBeTrue();
});

it('considers an item unavailable when the item is disabled', function () {
    $service = app(MenuAvailabilityService::class);

    expect($service->isAvailable(rmsMenuItem(['is_available' => false])))->toBeFalse();
});

it('considers an item unavailable when its category is inactive', function () {
    $service = app(MenuAvailabilityService::class);
    $item = rmsMenuItem();

    expect($service->isAvailable($item))->toBeTrue();

    $item->category->update(['is_active' => false]);
    $item->unsetRelation('category');

    expect($service->isAvailable($item))->toBeFalse();
});

it('filters availableItemsForRestaurant to only available items', function () {
    $category = MenuCategory::factory()->create(['is_active' => true]);

    MenuItem::factory()->create([
        'menu_category_id' => $category->id,
        'restaurant_id' => $category->restaurant_id,
        'is_available' => true,
    ]);
    MenuItem::factory()->create([
        'menu_category_id' => $category->id,
        'restaurant_id' => $category->restaurant_id,
        'is_available' => false,
    ]);

    $items = app(MenuAvailabilityService::class)->availableItemsForRestaurant($category->restaurant_id);

    expect($items)->toHaveCount(1)
        ->and($items->first()->is_available)->toBeTrue();
});
