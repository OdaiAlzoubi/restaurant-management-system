<?php

namespace Database\Factories\Domains\Menu\Models;

use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Menu\Models\MenuItem;
use App\Domains\Restaurant\Models\Restaurant;
use Illuminate\Database\Eloquent\Factories\Factory;

class MenuItemFactory extends Factory
{
    protected $model = MenuItem::class;

    /**
     * Curated bilingual pairs (name, description, price) so translation-
     * dependent tests are meaningful and prices stay sane.
     */
    private const ITEMS = [
        ['en' => 'Hummus', 'ar' => 'حمص', 'desc_en' => 'Creamy chickpea dip with olive oil and paprika.', 'desc_ar' => 'حمص كريمي مع زيت زيتون وبابريكا.', 'price' => 4.5],
        ['en' => 'Falafel', 'ar' => 'فلافل', 'desc_en' => 'Crispy chickpea patties with tahini sauce.', 'desc_ar' => 'أقراص حمص مقرمشة مع صلصة الطحينة.', 'price' => 3.5],
        ['en' => 'Grilled Chicken', 'ar' => 'دجاج مشوي', 'desc_en' => 'Marinated chicken breast, char-grilled.', 'desc_ar' => 'صدر دجاج متبل ومشوي على الفحم.', 'price' => 8.5],
        ['en' => 'Mixed Grill', 'ar' => 'مشاوي مشكلة', 'desc_en' => 'Assorted kebabs with grilled tomatoes and rice.', 'desc_ar' => 'تشكيلة كباب مع طماطم مشوية وأرز.', 'price' => 14.0],
        ['en' => 'Classic Beef Burger', 'ar' => 'برغر لحم كلاسيكي', 'desc_en' => 'Angus beef patty, cheddar, lettuce, house sauce.', 'desc_ar' => 'قطعة لحم أنجوس، جبنة شيدر، خس وصلصة خاصة.', 'price' => 6.0],
        ['en' => 'Margherita Pizza', 'ar' => 'بيتزا مارغريتا', 'desc_en' => 'Tomato, fresh mozzarella, basil, olive oil.', 'desc_ar' => 'طماطم، موزاريلا طازجة، ريحان وزيت زيتون.', 'price' => 5.5],
        ['en' => 'Kunafa', 'ar' => 'كنافة', 'desc_en' => 'Crispy pastry, sweet cheese, pistachio, syrup.', 'desc_ar' => 'كنافة نابلسية بالجبنة الحلوة والفستق والقطر.', 'price' => 3.0],
        ['en' => 'Mint Lemonade', 'ar' => 'ليمونادة بالنعناع', 'desc_en' => 'Fresh lemon juice blended with mint leaves.', 'desc_ar' => 'عصير ليمون طازج ممزوج بأوراق النعناع.', 'price' => 2.5],
    ];

    public function definition(): array
    {
        $item = $this->faker->unique()->randomElement(self::ITEMS);

        return [
            'restaurant_id' => Restaurant::factory(),
            'menu_category_id' => MenuCategory::factory(),
            'name' => ['en' => $item['en'], 'ar' => $item['ar']],
            'description' => ['en' => $item['desc_en'], 'ar' => $item['desc_ar']],
            'price' => $item['price'],
            'is_available' => true,
            'is_active' => true,
            'sort_order' => 0,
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

    public function available(): static
    {
        return $this->state(fn () => ['is_available' => true]);
    }

    public function unavailable(): static
    {
        return $this->state(fn () => ['is_available' => false]);
    }
}
