<?php

namespace Database\Factories\Domains\Restaurant\Models;

use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Models\Restaurant;
use Illuminate\Database\Eloquent\Factories\Attributes\UseModel;
use Illuminate\Database\Eloquent\Factories\Factory;

#[UseModel(DiningTable::class)]
class DiningTableFactory extends Factory
{
    private static int $counter = 1000;

    public function definition(): array
    {
        self::$counter++;

        return [
            'restaurant_id' => Restaurant::factory(),
            'branch_id' => Branch::factory(),
            'table_number' => (string) self::$counter,
            'seats_count' => 4,
            'status' => 'available',
        ];
    }

    public function forBranch(Branch $branch): static
    {
        return $this->state(fn (array $attributes) => [
            'branch_id' => $branch->id,
            'restaurant_id' => $branch->restaurant_id,
        ]);
    }
}
