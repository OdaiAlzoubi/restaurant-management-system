<?php

use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Menu\Models\MenuItem;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

it('lets super_admin create a category with a translatable name', function () {
    $restaurant = Restaurant::factory()->create();
    $this->actingAs(rmsMenuUser('super_admin', $restaurant));

    $this->post(route('menu.categories.store'), [
        'name' => ['en' => 'Drinks', 'ar' => 'مشروبات'],
        'description' => ['en' => 'Cold and hot beverages.', 'ar' => 'مشروبات باردة وساخنة.'],
    ])->assertRedirect(route('menu.categories.index'));

    $category = MenuCategory::where('restaurant_id', $restaurant->id)
        ->where('name->en', 'Drinks')
        ->first();

    expect($category)->not->toBeNull()
        ->and($category->getTranslation('name', 'en'))->toBe('Drinks')
        ->and($category->getTranslation('name', 'ar'))->toBe('مشروبات')
        ->and($category->is_active)->toBeTrue();
});

it('lets super_admin update a category', function () {
    $restaurant = Restaurant::factory()->create();
    $category = rmsMenuCategoryFor($restaurant);

    $this->actingAs(rmsMenuUser('super_admin', $restaurant))
        ->patch(route('menu.categories.update', $category), [
            'name' => ['en' => 'Appetizers', 'ar' => 'أطباق بداية'],
            'is_active' => false,
        ])
        ->assertRedirect(route('menu.categories.index'));

    $category->refresh();

    expect($category->getTranslation('name', 'en'))->toBe('Appetizers')
        ->and($category->is_active)->toBeFalse();
});

it('lets admin create a menu item with an image', function () {
    Storage::fake('public');
    $restaurant = Restaurant::factory()->create();
    $category = rmsMenuCategoryFor($restaurant);

    $this->actingAs(rmsMenuUser('admin', $restaurant))
        ->post(route('menu.items.store'), [
            'menu_category_id' => $category->id,
            'name' => ['en' => 'Lamb Kebab', 'ar' => 'كباب لحم'],
            'price' => '11.75',
            'is_available' => 1,
            'image' => UploadedFile::fake()->image('kebab.jpg'),
        ])
        ->assertRedirect(route('menu.items.index'));

    $item = MenuItem::where('restaurant_id', $restaurant->id)
        ->where('name->en', 'Lamb Kebab')
        ->first();

    expect($item)->not->toBeNull()
        ->and($item->price)->toBe('11.75')
        ->and($item->image_path)->not->toBeNull()
        ->and(Storage::disk('public')->exists($item->image_path))->toBeTrue();
});

it('lets admin update an item and toggle availability', function () {
    $restaurant = Restaurant::factory()->create();
    $item = rmsMenuItemFor($restaurant);

    $this->actingAs(rmsMenuUser('admin', $restaurant))
        ->patch(route('menu.items.update', $item), [
            'menu_category_id' => $item->menu_category_id,
            'name' => ['en' => 'Renamed Dish', 'ar' => 'طبق جديد'],
            'price' => '13.25',
        ])
        ->assertRedirect(route('menu.items.index'));

    expect($item->refresh()->price)->toBe('13.25');

    $this->post(route('menu.items.unavailable', $item))
        ->assertRedirect(route('menu.items.index'));

    expect($item->refresh()->is_available)->toBeFalse();

    $this->post(route('menu.items.available', $item))
        ->assertRedirect(route('menu.items.index'));

    expect($item->refresh()->is_available)->toBeTrue();
});

it('lets admin delete an item', function () {
    $restaurant = Restaurant::factory()->create();
    $item = rmsMenuItemFor($restaurant);

    $this->actingAs(rmsMenuUser('admin', $restaurant))
        ->delete(route('menu.items.destroy', $item))
        ->assertRedirect(route('menu.items.index'));

    expect(MenuItem::find($item->id))->toBeNull()
        ->and(MenuItem::withTrashed()->find($item->id))->not->toBeNull();
});

it('shows active-but-unavailable items on the public menu with an indicator', function () {
    $restaurant = Restaurant::factory()->create();
    $branch = Branch::factory()->forRestaurant($restaurant)->create();
    $category = rmsMenuCategoryFor($restaurant);
    $unavailable = rmsMenuItemFor($restaurant, $category, [
        'name' => ['en' => 'Out of Stock Dish', 'ar' => 'طبق غير متوفر'],
        'is_available' => false,
    ]);
    $available = rmsMenuItemFor($restaurant, $category, [
        'name' => ['en' => 'Fresh Dish', 'ar' => 'طبق طازج'],
        'sort_order' => 1,
    ]);

    $this->get(route('menu.public', ['branch' => $branch->id]))
        ->assertOk()
        ->assertSee($unavailable->getTranslation('name', 'en'))
        ->assertSee(__('public-menu.currently_unavailable'))
        ->assertSee($available->getTranslation('name', 'en'));
});

it('hides inactive items from the public menu', function () {
    $restaurant = Restaurant::factory()->create();
    $branch = Branch::factory()->forRestaurant($restaurant)->create();
    $category = rmsMenuCategoryFor($restaurant);
    $item = rmsMenuItemFor($restaurant, $category, [
        'name' => ['en' => 'Retired Dish', 'ar' => 'طبق أُوقف'],
        'is_active' => false,
    ]);

    $this->get(route('menu.public', ['branch' => $branch->id]))
        ->assertOk()
        ->assertDontSee($item->getTranslation('name', 'en'));
});

it('lets a waiter view the menu lists but never mutate them', function () {
    $restaurant = Restaurant::factory()->create();
    rmsMenuCategoryFor($restaurant);

    $this->actingAs(rmsMenuUser('waiter', $restaurant))
        ->get(route('menu.categories.index'))
        ->assertOk();

    $this->actingAs(rmsMenuUser('waiter', $restaurant))
        ->get(route('menu.items.index'))
        ->assertOk();

    $this->actingAs(rmsMenuUser('waiter', $restaurant))
        ->post(route('menu.categories.store'), [
            'name' => ['en' => 'Nope', 'ar' => 'لا'],
        ])
        ->assertForbidden();
});

function rmsMenuUser(string $role, Restaurant $restaurant): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => $restaurant->id,
        'branch_id' => null,
    ]);
    $user->assignRole($role);

    return $user;
}

function rmsMenuCategoryFor(Restaurant $restaurant): MenuCategory
{
    return MenuCategory::factory()->create(['restaurant_id' => $restaurant->id]);
}

function rmsMenuItemFor(Restaurant $restaurant, ?MenuCategory $category = null, array $overrides = []): MenuItem
{
    return MenuItem::factory()->create(array_merge([
        'restaurant_id' => $restaurant->id,
        'menu_category_id' => ($category ?? rmsMenuCategoryFor($restaurant))->id,
        'sort_order' => 0,
    ], $overrides));
}
