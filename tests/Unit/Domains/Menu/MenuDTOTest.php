<?php

use App\Domains\Menu\DTOs\MenuCategoryDTO;
use App\Domains\Menu\DTOs\MenuItemDTO;

it('builds a menu item DTO from an array of validated data', function () {
    $dto = MenuItemDTO::fromArray([
        'restaurant_id' => '7',
        'menu_category_id' => '12',
        'name' => ['en' => 'Hummus', 'ar' => 'حمص'],
        'description' => ['en' => 'Dip', 'ar' => 'مقبلات'],
        'price' => '9.50',
        'is_active' => 1,
        'is_available' => 0,
        'branch_overrides' => [
            ['branch_id' => 1, 'price_override' => '8.00', 'is_available_override' => null],
        ],
    ]);

    expect($dto->restaurantId)->toBe(7)
        ->and($dto->menuCategoryId)->toBe(12)
        ->and($dto->name)->toBe(['en' => 'Hummus', 'ar' => 'حمص'])
        ->and($dto->description)->toBe(['en' => 'Dip', 'ar' => 'مقبلات'])
        ->and($dto->price)->toBe('9.50')
        ->and($dto->isActive)->toBeTrue()
        ->and($dto->isAvailable)->toBeFalse()
        ->and($dto->branchOverrides)->toBe([
            ['branch_id' => 1, 'price_override' => '8.00', 'is_available_override' => null],
        ]);
});

it('defaults menu item DTO flags when absent', function () {
    $dto = MenuItemDTO::fromArray([
        'restaurant_id' => 1,
        'menu_category_id' => 2,
        'name' => ['en' => 'Falafel'],
        'price' => '3.50',
    ]);

    expect($dto->isActive)->toBeTrue()
        ->and($dto->isAvailable)->toBeTrue()
        ->and($dto->description)->toBeNull()
        ->and($dto->branchOverrides)->toBe([]);
});

it('round-trips a menu item DTO through toArray', function () {
    $dto = MenuItemDTO::fromArray([
        'restaurant_id' => 3,
        'menu_category_id' => 4,
        'name' => ['en' => 'Kunafa', 'ar' => 'كنافة'],
        'description' => ['en' => 'Sweet', 'ar' => 'حلو'],
        'price' => '4.00',
        'branch_overrides' => [],
    ]);

    expect($dto->toArray())->toBe([
        'restaurant_id' => 3,
        'menu_category_id' => 4,
        'name' => ['en' => 'Kunafa', 'ar' => 'كنافة'],
        'description' => ['en' => 'Sweet', 'ar' => 'حلو'],
        'price' => '4.00',
        'is_active' => true,
        'is_available' => true,
        'branch_overrides' => [],
    ]);
});

it('builds a menu category DTO from validated data with defaults', function () {
    $dto = MenuCategoryDTO::fromArray([
        'restaurant_id' => 5,
        'name' => ['en' => 'Drinks', 'ar' => 'مشروبات'],
    ]);

    expect($dto->restaurantId)->toBe(5)
        ->and($dto->name)->toBe(['en' => 'Drinks', 'ar' => 'مشروبات'])
        ->and($dto->description)->toBeNull()
        ->and($dto->isActive)->toBeTrue();

    $dto = MenuCategoryDTO::fromArray([
        'restaurant_id' => 5,
        'name' => ['en' => 'Drinks', 'ar' => 'مشروبات'],
        'description' => ['en' => 'Beverages', 'ar' => 'مشروبات'],
        'is_active' => false,
    ]);

    expect($dto->description)->toBe(['en' => 'Beverages', 'ar' => 'مشروبات'])
        ->and($dto->isActive)->toBeFalse();
});
