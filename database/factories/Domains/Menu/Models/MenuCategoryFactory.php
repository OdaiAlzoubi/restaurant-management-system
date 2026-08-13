<?php

namespace Database\Factories\Domains\Menu\Models;

use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Restaurant\Models\Restaurant;
use Illuminate\Database\Eloquent\Factories\Factory;

class MenuCategoryFactory extends Factory
{
    protected $model = MenuCategory::class;

    /**
     * Curated bilingual pairs so translation-dependent tests are meaningful.
     */
    private const NAMES = [
        ['en' => 'Appetizers', 'ar' => 'مقبلات'],
        ['en' => 'Main Courses', 'ar' => 'أطباق رئيسية'],
        ['en' => 'Burgers', 'ar' => 'برغر'],
        ['en' => 'Pizza', 'ar' => 'بيتزا'],
        ['en' => 'Desserts', 'ar' => 'حلويات'],
        ['en' => 'Drinks', 'ar' => 'مشروبات'],
        ['en' => 'Grills', 'ar' => 'مشاوي'],
        ['en' => 'Salads', 'ar' => 'سلطات'],
    ];

    private const DESCRIPTIONS = [
        ['en' => 'Light bites to begin your meal.', 'ar' => 'مقبلات خفيفة لبدء وجبتك.'],
        ['en' => 'Hearty dishes for the main event.', 'ar' => 'أطباق شهية للوجبة الرئيسية.'],
        ['en' => 'Fresh ingredients, great taste.', 'ar' => 'مكونات طازجة ونكهة رائعة.'],
        ['en' => 'Cooked to order, served hot.', 'ar' => 'تُحضّر عند الطلب وتُقدّم ساخنة.'],
    ];

    public function definition(): array
    {
        $name = $this->faker->unique()->randomElement(self::NAMES);
        $description = $this->faker->randomElement(self::DESCRIPTIONS);

        return [
            'restaurant_id' => Restaurant::factory(),
            'name' => $name,
            'description' => $description,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => ['is_active' => true]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
