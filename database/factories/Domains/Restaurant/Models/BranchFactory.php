<?php

namespace Database\Factories\Domains\Restaurant\Models;

use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\Restaurant;
use Illuminate\Database\Eloquent\Factories\Attributes\UseModel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

#[UseModel(Branch::class)]
class BranchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'restaurant_id' => Restaurant::factory(),
            'name' => ['en' => $this->faker->company(), 'ar' => $this->faker->company()],
            'code' => 'BRN-'.Str::upper(Str::random(4)),
            'address' => $this->faker->address(),
            'phone' => $this->faker->phoneNumber(),
            'timezone' => null,
            'is_active' => true,
        ];
    }

    public function forRestaurant(Restaurant $restaurant): static
    {
        return $this->state(fn (array $attributes) => [
            'restaurant_id' => $restaurant->id,
        ]);
    }
}
