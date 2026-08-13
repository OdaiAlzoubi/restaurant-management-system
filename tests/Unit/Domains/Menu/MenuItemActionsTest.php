<?php

use App\Domains\Menu\Actions\CreateMenuItemAction;
use App\Domains\Menu\Actions\UpdateMenuItemAction;
use App\Domains\Menu\DTOs\MenuItemDTO;
use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Menu\Models\MenuItemBranch;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function rmsMenuActionContext(): array
{
    $restaurant = Restaurant::factory()->create();
    $category = MenuCategory::factory()->create(['restaurant_id' => $restaurant->id, 'is_active' => true]);
    $branchA = Branch::factory()->create(['restaurant_id' => $restaurant->id, 'is_active' => true]);
    $branchB = Branch::factory()->create(['restaurant_id' => $restaurant->id, 'is_active' => true]);

    $admin = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => $restaurant->id,
    ]);
    $admin->assignRole('admin');

    return [$restaurant, $category, $branchA, $branchB, $admin];
}

function rmsMenuActionDTO(array $data): MenuItemDTO
{
    return MenuItemDTO::fromArray(array_merge([
        'restaurant_id' => 1,
        'menu_category_id' => 1,
        'name' => ['en' => 'Hummus', 'ar' => 'حمص'],
        'description' => ['en' => 'Dip', 'ar' => 'مقبلات'],
        'price' => '4.50',
        'is_active' => true,
        'is_available' => true,
    ], $data));
}

it('creates an item and syncs every submitted branch override as a sparse pivot row', function () {
    [$restaurant, $category, $branchA, $branchB, $admin] = rmsMenuActionContext();

    $item = app(CreateMenuItemAction::class)->create($admin, rmsMenuActionDTO([
        'restaurant_id' => $restaurant->id,
        'menu_category_id' => $category->id,
        'branch_overrides' => [
            ['branch_id' => $branchA->id, 'price_override' => null, 'is_available_override' => false],
            ['branch_id' => $branchB->id, 'price_override' => '3.99', 'is_available_override' => null],
        ],
    ]));

    expect($item->exists)->toBeTrue()
        ->and($item->restaurant_id)->toBe($restaurant->id)
        ->and($item->branchOverrides)->toHaveCount(2);

    $overrideA = $item->branchOverrides->firstWhere('branch_id', $branchA->id);
    $overrideB = $item->branchOverrides->firstWhere('branch_id', $branchB->id);

    expect($overrideA->is_available_override)->toBeFalse()
        ->and($overrideA->price_override)->toBeNull()
        ->and($overrideB->price_override)->toBe('3.99')
        ->and($overrideB->is_available_override)->toBeNull();
});

it('leaves the pivot sparse when a submitted row has no values', function () {
    [$restaurant, $category, $branchA, , $admin] = rmsMenuActionContext();

    $item = app(CreateMenuItemAction::class)->create($admin, rmsMenuActionDTO([
        'restaurant_id' => $restaurant->id,
        'menu_category_id' => $category->id,
        'branch_overrides' => [
            ['branch_id' => $branchA->id, 'price_override' => null, 'is_available_override' => null],
        ],
    ]));

    expect(MenuItemBranch::query()->where('menu_item_id', $item->id)->count())->toBe(0);
});

it('assigns the next sort order within the category', function () {
    [$restaurant, $category, , , $admin] = rmsMenuActionContext();

    $first = app(CreateMenuItemAction::class)->create($admin, rmsMenuActionDTO([
        'restaurant_id' => $restaurant->id,
        'menu_category_id' => $category->id,
    ]));

    $second = app(CreateMenuItemAction::class)->create($admin, rmsMenuActionDTO([
        'restaurant_id' => $restaurant->id,
        'menu_category_id' => $category->id,
        'name' => ['en' => 'Falafel', 'ar' => 'فلافل'],
    ]));

    expect($first->sort_order)->toBe(1)
        ->and($second->sort_order)->toBe(2);
});

it('updates an item and replaces its branch overrides wholesale', function () {
    [$restaurant, $category, $branchA, $branchB, $admin] = rmsMenuActionContext();

    $item = app(CreateMenuItemAction::class)->create($admin, rmsMenuActionDTO([
        'restaurant_id' => $restaurant->id,
        'menu_category_id' => $category->id,
        'branch_overrides' => [
            ['branch_id' => $branchA->id, 'price_override' => '9.99', 'is_available_override' => null],
        ],
    ]));

    app(UpdateMenuItemAction::class)->update(
        $admin,
        $item,
        rmsMenuActionDTO([
            'restaurant_id' => $restaurant->id,
            'menu_category_id' => $category->id,
            'price' => '5.00',
            'branch_overrides' => [
                ['branch_id' => $branchB->id, 'price_override' => '4.00', 'is_available_override' => null],
            ],
        ]),
    );

    expect($item->fresh()->price)->toBe('5.00')
        ->and($item->fresh()->branchOverrides)->toHaveCount(1)
        ->and($item->fresh()->branchOverrides->first()->branch_id)->toBe($branchB->id);
});

it('clears a branches override when its submitted row becomes empty', function () {
    [$restaurant, $category, $branchA, , $admin] = rmsMenuActionContext();

    $item = app(CreateMenuItemAction::class)->create($admin, rmsMenuActionDTO([
        'restaurant_id' => $restaurant->id,
        'menu_category_id' => $category->id,
        'branch_overrides' => [
            ['branch_id' => $branchA->id, 'price_override' => '9.99', 'is_available_override' => null],
        ],
    ]));

    app(UpdateMenuItemAction::class)->update(
        $admin,
        $item,
        rmsMenuActionDTO([
            'restaurant_id' => $restaurant->id,
            'menu_category_id' => $category->id,
            'branch_overrides' => [
                ['branch_id' => $branchA->id, 'price_override' => null, 'is_available_override' => null],
            ],
        ]),
    );

    expect($item->fresh()->branchOverrides)->toHaveCount(0);
});

it('stores, replaces and removes item images while keeping disk usage in sync', function () {
    Storage::fake('public');
    [$restaurant, $category, , , $admin] = rmsMenuActionContext();

    $item = app(CreateMenuItemAction::class)->create(
        $admin,
        rmsMenuActionDTO([
            'restaurant_id' => $restaurant->id,
            'menu_category_id' => $category->id,
        ]),
        UploadedFile::fake()->image('initial.jpg'),
    );

    expect($item->image_path)->not->toBeNull()
        ->and(Storage::disk('public')->exists($item->image_path))->toBeTrue();

    $oldPath = $item->image_path;

    app(UpdateMenuItemAction::class)->update(
        $admin,
        $item,
        rmsMenuActionDTO([
            'restaurant_id' => $restaurant->id,
            'menu_category_id' => $category->id,
        ]),
        UploadedFile::fake()->image('replacement.jpg'),
    );

    expect($item->fresh()->image_path)->not->toBe($oldPath)
        ->and(Storage::disk('public')->exists($item->fresh()->image_path))->toBeTrue()
        ->and(Storage::disk('public')->exists($oldPath))->toBeFalse();

    app(UpdateMenuItemAction::class)->update(
        $admin,
        $item,
        rmsMenuActionDTO([
            'restaurant_id' => $restaurant->id,
            'menu_category_id' => $category->id,
        ]),
        removeImage: true,
    );

    expect($item->fresh()->image_path)->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});
