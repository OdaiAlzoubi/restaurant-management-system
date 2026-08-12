<?php

use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Models\Restaurant;
use Database\Seeders\DemoRestaurantSeeder;
use Illuminate\Support\Facades\Storage;

function rmsSeederCounts(): array
{
    return [
        'restaurants' => Restaurant::count(),
        'branches' => Branch::count(),
        'tables' => DiningTable::count(),
    ];
}

it('is idempotent across repeated runs', function () {
    $this->seed(DemoRestaurantSeeder::class);

    $first = rmsSeederCounts();

    expect($first['restaurants'])->toBe(1)
        ->and($first['branches'])->toBe(1)
        ->and($first['tables'])->toBe(8);

    $this->seed(DemoRestaurantSeeder::class);
    $this->seed(DemoRestaurantSeeder::class);

    expect(rmsSeederCounts())->toBe($first);
});

it('gives every seeded table a unique qr token of the configured length', function () {
    $this->seed(DemoRestaurantSeeder::class);

    $tokens = DiningTable::pluck('qr_token');

    expect($tokens->count())->toBe(8)
        ->and($tokens->map(fn (string $token) => strlen($token))->unique()->values()->all())->toBe([48])
        ->and($tokens->unique()->count())->toBe(8);
});

it('does not write qr image files during seeding', function () {
    Storage::fake('public');

    $before = count(Storage::disk('public')->allFiles('qr'));

    $this->seed(DemoRestaurantSeeder::class);

    expect(count(Storage::disk('public')->allFiles('qr')))->toBe($before);
});
