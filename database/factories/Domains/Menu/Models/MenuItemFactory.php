<?php

namespace Database\Factories\Domains\Menu\Models;

use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Menu\Models\MenuItem;
use App\Domains\Restaurant\Models\Restaurant;
use Illuminate\Database\Eloquent\Factories\Factory;

class MenuItemFactory extends Factory
{
    protected $model = MenuItem::class;

    public function definition(): array
    {
        return [
            'restaurant_id' => Restaurant::factory(),
            'menu_category_id' => MenuCategory::factory(),
            'name' => ['en' => $this->faker->unique()->words(2, true), 'ar' => $this->faker->words(2, true)],
            'description' => ['en' => $this->faker->sentence(), 'ar' => $this->faker->sentence()],
            'price' => $this->faker->randomFloat(2, 1, 50),
            'is_available' => true,
            'preparation_time_minutes' => null,
            'sort_order' => 0,
        ];
    }
}
