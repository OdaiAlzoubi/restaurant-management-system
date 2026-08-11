<?php

use App\Domains\Auth\DTOs\RegisterStaffDTO;

it('constructs a DTO with every attribute', function () {
    $dto = new RegisterStaffDTO(
        name: 'Jane',
        email: 'jane@rms.test',
        phone: '1234',
        password: 'SecretPass1',
        locale: 'ar',
        restaurantId: 3,
        branchId: 5,
        role: 'cashier',
    );

    expect($dto->name)->toBe('Jane')
        ->and($dto->email)->toBe('jane@rms.test')
        ->and($dto->phone)->toBe('1234')
        ->and($dto->password)->toBe('SecretPass1')
        ->and($dto->locale)->toBe('ar')
        ->and($dto->restaurantId)->toBe(3)
        ->and($dto->branchId)->toBe(5)
        ->and($dto->role)->toBe('cashier');
});

it('round-trips a full input array through fromArray and toArray', function () {
    $input = [
        'name' => 'Jane',
        'email' => 'jane@rms.test',
        'phone' => '1234',
        'password' => 'SecretPass1',
        'locale' => 'ar',
        'restaurant_id' => 3,
        'branch_id' => 5,
        'role' => 'cashier',
    ];

    expect(RegisterStaffDTO::fromArray($input)->toArray())->toBe($input);
});

it('defaults the optional attributes from an empty input array', function () {
    $dto = RegisterStaffDTO::fromArray([
        'name' => 'Jane',
        'email' => 'jane@rms.test',
        'password' => 'SecretPass1',
    ]);

    expect($dto->phone)->toBeNull()
        ->and($dto->locale)->toBe('en')
        ->and($dto->restaurantId)->toBeNull()
        ->and($dto->branchId)->toBeNull()
        ->and($dto->role)->toBe('waiter');
});

it('keeps the optional phone, restaurant and branch as null when untouched', function () {
    $dto = new RegisterStaffDTO(
        name: 'Jane',
        email: 'jane@rms.test',
        phone: null,
        password: 'SecretPass1',
        locale: 'en',
        restaurantId: null,
        branchId: null,
        role: 'waiter',
    );

    expect($dto->phone)->toBeNull()
        ->and($dto->restaurantId)->toBeNull()
        ->and($dto->branchId)->toBeNull();
});

it('is immutable', function () {
    $dto = RegisterStaffDTO::fromArray([
        'name' => 'Jane',
        'email' => 'jane@rms.test',
        'password' => 'SecretPass1',
    ]);

    expect(fn () => $dto->name = 'Other')->toThrow(Error::class);
    expect(fn () => $dto->role = 'admin')->toThrow(Error::class);
});
