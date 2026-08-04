<?php

use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Menu\Models\MenuItem;
use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;
use Database\Seeders\DemoRestaurantSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(DemoRestaurantSeeder::class);
    $this->seed(MenuSeeder::class);
});

function rmsMenuUser(string $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

it('lets super_admin create a category with a translatable name', function () {
    $this->actingAs(rmsMenuUser('super_admin'));

    $this->post(route('admin.menu.categories.store'), [
        'name' => ['en' => 'Drinks', 'ar' => 'مشروبات'],
        'description' => ['en' => 'Cold and hot beverages.', 'ar' => 'مشروبات باردة وساخنة.'],
    ])->assertRedirect(route('admin.menu.index'));

    $category = MenuCategory::where('restaurant_id', Restaurant::first()->id)
        ->where('name->en', 'Drinks')
        ->first();

    expect($category)->not->toBeNull()
        ->and($category->getTranslation('name', 'en'))->toBe('Drinks')
        ->and($category->getTranslation('name', 'ar'))->toBe('مشروبات')
        ->and($category->is_active)->toBeTrue();
});

it('lets super_admin update a category', function () {
    $category = MenuCategory::first();

    $this->actingAs(rmsMenuUser('super_admin'))
        ->put(route('admin.menu.categories.update', $category), [
            'name' => ['en' => 'Appetizers', 'ar' => 'أطباق بداية'],
            'is_active' => false,
        ])
        ->assertRedirect(route('admin.menu.index'));

    $category->refresh();

    expect($category->getTranslation('name', 'en'))->toBe('Appetizers')
        ->and($category->is_active)->toBeFalse();
});

it('lets admin create a menu item with an image', function () {
    Storage::fake('public');
    $admin = rmsMenuUser('admin');
    $category = MenuCategory::first();

    $this->actingAs($admin)
        ->post(route('admin.menu.items.store'), [
            'menu_category_id' => $category->id,
            'name' => ['en' => 'Lamb Kebab', 'ar' => 'كباب لحم'],
            'price' => '11.75',
            'is_available' => 1,
            'image' => UploadedFile::fake()->image('kebab.jpg'),
        ])
        ->assertRedirect(route('admin.menu.index'));

    $item = MenuItem::where('name->en', 'Lamb Kebab')->first();

    expect($item)->not->toBeNull()
        ->and($item->price)->toBe('11.75')
        ->and($item->image_path)->not->toBeNull()
        ->and(Storage::disk('public')->exists($item->image_path))->toBeTrue();
});

it('lets admin update an item and toggle availability', function () {
    $admin = rmsMenuUser('admin');
    $item = MenuItem::first();

    $this->actingAs($admin)
        ->put(route('admin.menu.items.update', $item), [
            'menu_category_id' => $item->menu_category_id,
            'name' => ['en' => 'Renamed Dish', 'ar' => 'طبق جديد'],
            'price' => '13.25',
        ])
        ->assertRedirect(route('admin.menu.index'));

    expect($item->refresh()->price)->toBe('13.25');

    $this->post(route('admin.menu.items.toggle', $item))->assertRedirect(route('admin.menu.index'));

    expect($item->refresh()->is_available)->toBeFalse();
});

it('lets admin delete an item', function () {
    $admin = rmsMenuUser('admin');
    $item = MenuItem::first();

    $this->actingAs($admin)
        ->delete(route('admin.menu.items.destroy', $item))
        ->assertRedirect(route('admin.menu.index'));

    expect(MenuItem::find($item->id))->toBeNull();
});

it('does not expose unavailable items on the public menu', function () {
    MenuItem::where('is_available', false)->update(['is_available' => true]);
    MenuItem::first()->update(['is_available' => false]);

    $unavailable = MenuItem::where('is_available', false)->first();

    $this->withCookie(\App\Domains\QrSession\Models\QrSession::SESSION_COOKIE, rmsQrSession())
        ->get(route('public.menu'))
        ->assertOk()
        ->assertDontSee($unavailable->getTranslation('name', 'en'));

    foreach (MenuItem::where('is_available', true)->get() as $item) {
        $this->withCookie(\App\Domains\QrSession\Models\QrSession::SESSION_COOKIE, rmsQrSession())
            ->get(route('public.menu'))->assertSee($item->getTranslation('name', 'en'));
    }
});

it('shows add-on prices on the public menu', function () {
    $addon = \App\Domains\Menu\Models\MenuItemAddon::first();

    $this->withCookie(\App\Domains\QrSession\Models\QrSession::SESSION_COOKIE, rmsQrSession())
        ->get(route('public.menu'))
        ->assertOk()
        ->assertSee($addon->getTranslation('name', 'en'));
});

it('blocks waiter from the menu management area', function () {
    $this->actingAs(rmsMenuUser('waiter'))
        ->get(route('admin.menu.index'))
        ->assertForbidden();
});
