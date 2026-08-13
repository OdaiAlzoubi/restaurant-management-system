<?php

use App\Domains\Orders\DTOs\OrderItemDTO;

it('builds an order item DTO from a validated payload', function () {
    $dto = OrderItemDTO::fromArray([
        'menu_item_id' => '42',
        'quantity' => '3',
        'addons' => [['id' => 7, 'quantity' => 2]],
        'notes' => 'no onions',
    ]);

    expect($dto->menuItemId)->toBe(42)
        ->and($dto->quantity)->toBe(3)
        ->and($dto->addons)->toBe([['id' => 7, 'quantity' => 2]])
        ->and($dto->notes)->toBe('no onions');
});

it('floors a zero or negative quantity to one', function () {
    expect(OrderItemDTO::fromArray(['menu_item_id' => 1, 'quantity' => 0])->quantity)->toBe(1)
        ->and(OrderItemDTO::fromArray(['menu_item_id' => 1, 'quantity' => -4])->quantity)->toBe(1);
});

it('defaults add-ons and notes to null when absent', function () {
    $dto = OrderItemDTO::fromArray(['menu_item_id' => 9, 'quantity' => 1]);

    expect($dto->addons)->toBeNull()
        ->and($dto->notes)->toBeNull();
});

it('round-trips an order item DTO through toArray', function () {
    $dto = OrderItemDTO::fromArray([
        'menu_item_id' => 2,
        'quantity' => 1,
        'addons' => null,
        'notes' => null,
    ]);

    expect($dto->toArray())->toBe([
        'menu_item_id' => 2,
        'quantity' => 1,
        'addons' => null,
        'notes' => null,
    ]);
});
