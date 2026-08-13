<?php

use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Menu\Models\MenuItem;
use App\Domains\Menu\Models\MenuItemBranch;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\Restaurant;
use Illuminate\Support\Facades\DB;

function rmsMenuResolutionItem(Branch $branch, array $overrides = []): MenuItem
{
    $category = MenuCategory::factory()->create(['restaurant_id' => $branch->restaurant_id, 'is_active' => true]);

    return MenuItem::factory()->create(array_merge([
        'restaurant_id' => $branch->restaurant_id,
        'menu_category_id' => $category->id,
        'price' => 10.00,
        'is_available' => true,
    ], $overrides));
}

function rmsMenuResolutionBranch(Restaurant $restaurant): Branch
{
    return Branch::factory()->create(['restaurant_id' => $restaurant->id, 'is_active' => true]);
}

function rmsMenuResolutionOverride(MenuItem $item, Branch $branch, array $overrides): MenuItemBranch
{
    return MenuItemBranch::query()->create(array_merge([
        'menu_item_id' => $item->id,
        'branch_id' => $branch->id,
        'price_override' => null,
        'is_available_override' => null,
    ], $overrides));
}

it('falls back to the restaurant price when the branch has no override', function () {
    $restaurant = Restaurant::factory()->create();
    $branch = rmsMenuResolutionBranch($restaurant);
    $item = rmsMenuResolutionItem($branch);

    $item->load('branchOverrides');

    expect($item->effectivePrice())->toBe('10.00')
        ->and($item->effectivePrice($branch))->toBe('10.00');
});

it('applies a branch price override when set, including a zero price', function () {
    $restaurant = Restaurant::factory()->create();
    $branch = rmsMenuResolutionBranch($restaurant);
    $item = rmsMenuResolutionItem($branch);
    rmsMenuResolutionOverride($item, $branch, ['price_override' => 8.50]);

    $item->load('branchOverrides');

    expect($item->effectivePrice($branch))->toBe('8.50');
});

it('treats an explicit zero override as a real override rather than inherited', function () {
    $restaurant = Restaurant::factory()->create();
    $branch = rmsMenuResolutionBranch($restaurant);
    $item = rmsMenuResolutionItem($branch);
    rmsMenuResolutionOverride($item, $branch, ['price_override' => 0.00]);

    $item->load('branchOverrides');

    expect($item->effectivePrice($branch))->toBe('0.00');
});

it('ignores overrides belonging to other branches', function () {
    $restaurant = Restaurant::factory()->create();
    $branchA = rmsMenuResolutionBranch($restaurant);
    $branchB = rmsMenuResolutionBranch($restaurant);
    $item = rmsMenuResolutionItem($branchA);
    rmsMenuResolutionOverride($item, $branchB, ['price_override' => 6.00, 'is_available_override' => false]);

    $item->load('branchOverrides');

    expect($item->effectivePrice($branchA))->toBe('10.00')
        ->and($item->isAvailableFor($branchA))->toBeTrue()
        ->and($item->effectivePrice($branchB))->toBe('6.00')
        ->and($item->isAvailableFor($branchB))->toBeFalse();
});

it('inherits the restaurant availability when the branch override value is null', function () {
    $restaurant = Restaurant::factory()->create();
    $branch = rmsMenuResolutionBranch($restaurant);
    $item = rmsMenuResolutionItem($branch, ['is_available' => false]);
    rmsMenuResolutionOverride($item, $branch, ['is_available_override' => null]);

    $item->load('branchOverrides');

    expect($item->isAvailableFor($branch))->toBeFalse();

    $item->update(['is_available' => true]);

    expect($item->isAvailableFor($branch))->toBeTrue();
});

it('lets the branch override trump the restaurant availability either way', function () {
    $restaurant = Restaurant::factory()->create();
    $branch = rmsMenuResolutionBranch($restaurant);
    $restaurantUnavailable = rmsMenuResolutionItem($branch, ['is_available' => false]);
    rmsMenuResolutionOverride($restaurantUnavailable, $branch, ['is_available_override' => true]);

    $restaurantAvailable = rmsMenuResolutionItem($branch, ['is_available' => true]);
    rmsMenuResolutionOverride($restaurantAvailable, $branch, ['is_available_override' => false]);

    $restaurantUnavailable->load('branchOverrides');
    $restaurantAvailable->load('branchOverrides');

    expect($restaurantUnavailable->isAvailableFor($branch))->toBeTrue()
        ->and($restaurantAvailable->isAvailableFor($branch))->toBeFalse();
});

it('resolves overrides from the preloaded relation without touching the database', function () {
    $restaurant = Restaurant::factory()->create();
    $branch = rmsMenuResolutionBranch($restaurant);
    $item = rmsMenuResolutionItem($branch);
    rmsMenuResolutionOverride($item, $branch, ['price_override' => 4.00]);

    $item->load('branchOverrides');

    $queries = 0;
    DB::listen(function () use (&$queries) {
        $queries++;
    });

    expect($item->effectivePrice($branch))->toBe('4.00');

    expect($queries)->toBe(0);
});
