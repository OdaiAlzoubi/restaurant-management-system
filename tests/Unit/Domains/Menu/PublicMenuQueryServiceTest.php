<?php

use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Menu\Models\MenuItem;
use App\Domains\Menu\Models\MenuItemBranch;
use App\Domains\Menu\Services\PublicMenuQueryService;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\Restaurant;
use Illuminate\Support\Facades\DB;

function rmsPublicMenuBranch(Restaurant $restaurant): Branch
{
    return Branch::factory()->create([
        'restaurant_id' => $restaurant->id,
        'is_active' => true,
    ]);
}

function rmsPublicMenuItem(MenuCategory $category, array $overrides = []): MenuItem
{
    return MenuItem::factory()->create(array_merge([
        'restaurant_id' => $category->restaurant_id,
        'menu_category_id' => $category->id,
        'sort_order' => MenuItem::query()->where('menu_category_id', $category->id)->count(),
    ], $overrides));
}

it('returns only active categories, ordered by sort order', function () {
    $restaurant = Restaurant::factory()->create();
    $branch = rmsPublicMenuBranch($restaurant);

    $inactive = MenuCategory::factory()->create(['restaurant_id' => $restaurant->id, 'is_active' => false, 'sort_order' => 0]);
    $second = MenuCategory::factory()->create(['restaurant_id' => $restaurant->id, 'is_active' => true, 'sort_order' => 2]);
    $first = MenuCategory::factory()->create(['restaurant_id' => $restaurant->id, 'is_active' => true, 'sort_order' => 1]);
    $otherRestaurant = MenuCategory::factory()->create(['is_active' => true]);

    $categories = app(PublicMenuQueryService::class)->forBranch($branch, 'en');

    expect($categories->pluck('id')->all())->toBe([$first->id, $second->id])
        ->and($categories->pluck('id'))->not->toContain($inactive->id)
        ->and($categories->pluck('id'))->not->toContain($otherRestaurant->id);
});

it('returns only active items, ordered by sort order, scoped to the branch restaurant', function () {
    $restaurant = Restaurant::factory()->create();
    $branch = rmsPublicMenuBranch($restaurant);
    $category = MenuCategory::factory()->create(['restaurant_id' => $restaurant->id]);

    $hidden = rmsPublicMenuItem($category, ['is_active' => false, 'is_available' => true]);
    $first = rmsPublicMenuItem($category, ['sort_order' => 1]);
    $second = rmsPublicMenuItem($category, ['sort_order' => 2]);
    $unavailable = rmsPublicMenuItem($category, ['is_available' => false]);

    $otherRestaurantCategory = MenuCategory::factory()->create(['is_active' => true]);
    rmsPublicMenuItem($otherRestaurantCategory);

    $categories = app(PublicMenuQueryService::class)->forBranch($branch, 'en');

    $items = $categories->firstWhere('id', $category->id)->items;
    $itemIds = $items->pluck('id')->all();

    expect($itemIds)->toBe([$first->id, $second->id, $unavailable->id])
        ->and($items->pluck('id'))->not->toContain($hidden->id)
        ->and($categories->pluck('id'))->not->toContain($otherRestaurantCategory->id);
});

it('eager-loads override rows filtered to exactly the given branch', function () {
    $restaurant = Restaurant::factory()->create();
    $branchA = rmsPublicMenuBranch($restaurant);
    $branchB = rmsPublicMenuBranch($restaurant);
    $category = MenuCategory::factory()->create(['restaurant_id' => $restaurant->id]);
    $item = rmsPublicMenuItem($category);

    $overrideA = MenuItemBranch::query()->create([
        'menu_item_id' => $item->id,
        'branch_id' => $branchA->id,
        'price_override' => 9.99,
        'is_available_override' => null,
    ]);
    MenuItemBranch::query()->create([
        'menu_item_id' => $item->id,
        'branch_id' => $branchB->id,
        'price_override' => 7.77,
        'is_available_override' => null,
    ]);

    $categories = app(PublicMenuQueryService::class)->forBranch($branchA, 'en');

    $overrides = $categories->firstWhere('id', $category->id)->items->first()->branchOverrides;

    expect($overrides)->toHaveCount(1)
        ->and($overrides->first()->id)->toBe($overrideA->id)
        ->and($overrides->first()->price_override)->toBe('9.99');
});

it('keeps the query shape fixed regardless of menu size', function () {
    $restaurant = Restaurant::factory()->create();
    $branch = rmsPublicMenuBranch($restaurant);

    foreach (range(1, 3) as $sort) {
        $category = MenuCategory::factory()->create(['restaurant_id' => $restaurant->id, 'sort_order' => $sort]);
        rmsPublicMenuItem($category);
        rmsPublicMenuItem($category);
    }

    $queries = 0;
    DB::listen(function () use (&$queries) {
        $queries++;
    });

    app(PublicMenuQueryService::class)->forBranch($branch, 'en');

    expect($queries)->toBe(3);
});
