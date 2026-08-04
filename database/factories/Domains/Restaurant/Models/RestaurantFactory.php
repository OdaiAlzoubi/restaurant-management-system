<?php

namespace Database\Factories\Domains\Restaurant\Models;

use App\Domains\Restaurant\Models\Restaurant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class RestaurantFactory extends Factory
{
    protected $model = Restaurant::class;

    public function definition(): array
    {
        return [
            'name' => ['en' => $this->faker->company(), 'ar' => $this->faker->company()],
            'slug' => Str::slug($this->faker->unique()->company()),
            'default_locale' => 'en',
            'supported_locales' => ['en', 'ar'],
            'currency_code' => 'USD',
            'tax_rate' => 5.00,
            'service_charge_rate' => 10.00,
            'is_active' => true,
        ];
    }
}
