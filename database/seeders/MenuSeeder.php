<?php

namespace Database\Seeders;

use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Menu\Models\MenuItem;
use App\Domains\Menu\Models\MenuItemAddon;
use App\Domains\Restaurant\Models\Restaurant;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $restaurant = Restaurant::query()->orderBy('id')->first();

        if ($restaurant === null) {
            return;
        }

        $categories = [
            'starters' => [
                'name' => ['en' => 'Starters', 'ar' => 'مقبلات'],
                'description_en' => 'Light bites to begin your meal.',
                'description_ar' => 'مقبلات خفيفة لبدء وجبتك.',
                'items' => [
                    [
                        'name' => ['en' => 'Hummus', 'ar' => 'حمص'],
                        'description' => ['en' => 'Creamy chickpea dip with olive oil and paprika.', 'ar' => 'كريمة حمص مع زيت زيتون وبابريكا.'],
                        'price' => 4.50,
                        'is_available' => true,
                        'preparation_time_minutes' => 10,
                        'addons' => [
                            ['name' => ['en' => 'Extra Pita', 'ar' => 'خبز إضافي'], 'price' => 0.75],
                        ],
                    ],
                    [
                        'name' => ['en' => 'Falafel Plate', 'ar' => 'طبق فلافل'],
                        'description' => ['en' => 'Six crispy falafel balls with tahini sauce.', 'ar' => 'ستة أقراص فلافل مقرمشة مع صوص الطحينة.'],
                        'price' => 5.75,
                        'is_available' => true,
                        'preparation_time_minutes' => 15,
                    ],
                ],
            ],
            'mains' => [
                'name' => ['en' => 'Main Courses', 'ar' => 'أطباق رئيسية'],
                'description_en' => 'Our signature hot dishes.',
                'description_ar' => 'أطباقنا الرئيسية المميزة.',
                'items' => [
                    [
                        'name' => ['en' => 'Grilled Chicken', 'ar' => 'دجاج مشوي'],
                        'description' => ['en' => 'Marinated chicken breast with garlic sauce and rice.', 'ar' => 'صدر دجاج متبل مع صوص الثوم والأرز.'],
                        'price' => 12.50,
                        'is_available' => true,
                        'preparation_time_minutes' => 25,
                        'addons' => [
                            ['name' => ['en' => 'Extra Rice', 'ar' => 'أرز إضافي'], 'price' => 1.50],
                            ['name' => ['en' => 'Extra Sauce', 'ar' => 'صوص إضافي'], 'price' => 0.50],
                        ],
                    ],
                    [
                        'name' => ['en' => 'Beef Shawarma', 'ar' => 'شاورما لحم'],
                        'description' => ['en' => 'Slow-cooked beef shawarma with pickles and fries.', 'ar' => 'شاورما لحم مع المخللات والبطاطس.'],
                        'price' => 9.90,
                        'is_available' => true,
                        'preparation_time_minutes' => 20,
                    ],
                    [
                        'name' => ['en' => 'Mixed Grill', 'ar' => 'مشاوي مشكلة'],
                        'description' => ['en' => 'Kebab, shish taouk and lamb chops on one platter.', 'ar' => 'كباب وشيش طاووق وريش غنم على طبق واحد.'],
                        'price' => 19.00,
                        'is_available' => true,
                        'preparation_time_minutes' => 35,
                    ],
                ],
            ],
            'desserts' => [
                'name' => ['en' => 'Desserts', 'ar' => 'حلويات'],
                'description_en' => 'Sweet endings to your meal.',
                'description_ar' => 'نهايات حلوة لوجبتك.',
                'items' => [
                    [
                        'name' => ['en' => 'Baklava', 'ar' => 'بقلاوة'],
                        'description' => ['en' => 'Flaky pastry with pistachios and syrup.', 'ar' => 'عجينة مقرمشة بالفستق والقطر.'],
                        'price' => 6.25,
                        'is_available' => true,
                        'preparation_time_minutes' => 10,
                    ],
                    [
                        'name' => ['en' => 'Chocolate Molten Cake', 'ar' => 'كيكة الشوكولاتة'],
                        'description' => ['en' => 'Warm chocolate cake with a gooey center.', 'ar' => 'كيكة شوكولاتة دافئة بقلب سائل.'],
                        'price' => 7.00,
                        'is_available' => false,
                        'preparation_time_minutes' => 15,
                    ],
                ],
            ],
        ];

        $order = 0;

        foreach ($categories as $slug => $data) {
            $category = MenuCategory::create([
                'restaurant_id' => $restaurant->id,
                'name' => $data['name'],
                'description' => [
                    'en' => $data['description_en'],
                    'ar' => $data['description_ar'],
                ],
                'sort_order' => $order++,
                'is_active' => true,
            ]);

            $itemOrder = 0;

            foreach ($data['items'] as $itemData) {
                $addons = $itemData['addons'] ?? [];

                unset($itemData['addons']);

                $item = MenuItem::create(array_merge($itemData, [
                    'restaurant_id' => $restaurant->id,
                    'menu_category_id' => $category->id,
                    'sort_order' => $itemOrder++,
                ]));

                foreach ($addons as $addon) {
                    MenuItemAddon::create(array_merge($addon, ['menu_item_id' => $item->id]));
                }
            }
        }
    }
}
