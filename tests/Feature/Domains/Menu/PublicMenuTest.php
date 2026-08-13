<?php

use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Menu\Models\MenuItem;
use App\Domains\Menu\Models\MenuItemBranch;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\Restaurant;

function rmsPubMenuBranch(?Restaurant $restaurant = null): Branch
{
    $restaurant = $restaurant ?? Restaurant::factory()->create();

    return Branch::factory()->create([
        'restaurant_id' => $restaurant->id,
        'name' => ['en' => 'Downtown Branch', 'ar' => 'فرع وسط البلد'],
        'is_active' => true,
    ]);
}

function rmsPubMenuCategory(Branch $branch, array $overrides = []): MenuCategory
{
    return MenuCategory::factory()->create(array_merge([
        'restaurant_id' => $branch->restaurant_id,
        'sort_order' => MenuCategory::query()->where('restaurant_id', $branch->restaurant_id)->count(),
    ], $overrides));
}

function rmsPubMenuDish(MenuCategory $category, array $overrides = []): MenuItem
{
    return MenuItem::factory()->create(array_merge([
        'restaurant_id' => $category->restaurant_id,
        'menu_category_id' => $category->id,
    ], $overrides));
}

it('renders the public menu for an active branch with only active categories and items', function () {
    $branch = rmsPubMenuBranch();
    $category = rmsPubMenuCategory($branch, ['name' => ['en' => 'Appetizers', 'ar' => 'مقبلات']]);
    $visible = rmsPubMenuDish($category, ['name' => ['en' => 'Hummus', 'ar' => 'حمص']]);
    $hiddenItem = rmsPubMenuDish($category, ['name' => ['en' => 'Hidden Item', 'ar' => 'مخفي'], 'is_active' => false]);
    $hiddenCategory = rmsPubMenuCategory($branch, ['name' => ['en' => 'Secret', 'ar' => 'سري'], 'is_active' => false]);
    rmsPubMenuDish($hiddenCategory);

    $response = $this->get(route('menu.public', $branch->id));

    $response->assertOk()
        ->assertSee('Appetizers', false)
        ->assertSee('Hummus', false)
        ->assertDontSee('Hidden Item', false)
        ->assertDontSee('Secret', false);

    expect($response->viewData('branch')->id)->toBe($branch->id)
        ->and($response->viewData('categories')->pluck('id'))->toContain($category->id);
});

it('renders the menu in arabic when requested via the lang parameter', function () {
    $branch = rmsPubMenuBranch();
    $category = rmsPubMenuCategory($branch, ['name' => ['en' => 'Appetizers', 'ar' => 'مقبلات']]);
    rmsPubMenuDish($category, ['name' => ['en' => 'Hummus', 'ar' => 'حمص']]);

    $this->get('/menu/'.$branch->id.'?lang=ar')
        ->assertOk()
        ->assertSee('مقبلات', false)
        ->assertSee('حمص', false);
});

it('bakes the branch-adjacent override price into the data attributes', function () {
    $branch = rmsPubMenuBranch();
    $category = rmsPubMenuCategory($branch);
    $item = rmsPubMenuDish($category, ['price' => 6.00]);

    MenuItemBranch::query()->create([
        'menu_item_id' => $item->id,
        'branch_id' => $branch->id,
        'price_override' => 5.25,
        'is_available_override' => null,
    ]);

    $html = $this->get(route('menu.public', $branch->id))->getContent();

    expect($html)->toContain('data-price="5.25"')
        ->and($html)->not->toContain('data-price="6.00"');
});

it('marks an item as unavailable when the branch override disables it', function () {
    $branch = rmsPubMenuBranch();
    $category = rmsPubMenuCategory($branch);
    $item = rmsPubMenuDish($category, ['is_available' => true]);

    MenuItemBranch::query()->create([
        'menu_item_id' => $item->id,
        'branch_id' => $branch->id,
        'price_override' => null,
        'is_available_override' => false,
    ]);

    $this->get(route('menu.public', $branch->id))
        ->assertOk()
        ->assertSee('Currently unavailable', false);
});

it('returns 404 for an inactive or missing branch', function () {
    $inactive = rmsPubMenuBranch();
    $inactive->update(['is_active' => false]);

    $this->get(route('menu.public', $inactive->id))->assertNotFound();
    $this->get(route('menu.public', 99999))->assertNotFound();
});

it('shows the empty state when the branch has no active categories', function () {
    $branch = rmsPubMenuBranch();

    $this->get(route('menu.public', $branch->id))->assertOk()
        ->assertSee('The menu is empty.', false);
});
