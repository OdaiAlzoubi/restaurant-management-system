<?php

namespace Database\Factories\Domains\Menu\Models;

use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Restaurant\Models\Restaurant;
use Illuminate\Database\Eloquent\Factories\Factory;

class MenuCategoryFactory extends Factory
{
    protected $model = MenuCategory::class;

    public function definition(): array
    {
        return [
            'restaurant_id' => Restaurant::query()->orderBy('id')->first()?->id ?? Restaurant::factory(),
            'name' => ['en' => $this->faker->unique()->words(2, true), 'ar' => $this->faker->words(2, true)],
            'description' => ['en' => $this->faker->sentence(), 'ar' => $this->faker->sentence()],
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
