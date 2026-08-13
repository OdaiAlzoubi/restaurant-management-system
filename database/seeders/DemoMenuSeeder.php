<?php

namespace Database\Seeders;

use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Menu\Models\MenuItem;
use App\Domains\Menu\Models\MenuItemBranch;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\Restaurant;
use Illuminate\Database\Seeder;

/**
 * Dev-only demo menu (plan §21.2).
 *
 * Looks up the existing restaurant from Phase 2's RestaurantSeeder, seeds
 * bilingual categories/items per the brief, and — when branches exist — a
 * few sparse menu_item_branch override rows so the branch-override UI is
 * demonstrable locally.
 *
 * Deliberately NOT part of the default DatabaseSeeder chain (same precedent
 * as DemoBranchTableSeeder): an empty menu is a valid restaurant state.
 */
class DemoMenuSeeder extends Seeder
{
    public function run(): void
    {
        $restaurant = Restaurant::query()->firstOrFail();

        $menu = [
            'Appetizers' => [
                'ar' => 'مقبلات',
                'description_en' => 'Light bites to begin your meal.',
                'description_ar' => 'مقبلات خفيفة لبدء وجبتك.',
                'items' => [
                    ['en' => 'Hummus', 'ar' => 'حمص', 'en_desc' => 'Creamy chickpea dip with olive oil and paprika.', 'ar_desc' => 'حمص كريمي مع زيت زيتون وبابريكا.', 'price' => 4.50],
                    ['en' => 'Baba Ghanoush', 'ar' => 'متبل باذنجان', 'en_desc' => 'Smoked eggplant dip with garlic and lemon.', 'ar_desc' => 'متبل باذنجان مدخن مع ثوم وليمون.', 'price' => 4.00],
                    ['en' => 'Tabbouleh', 'ar' => 'تبولة', 'en_desc' => 'Parsley, bulgur, tomato and mint salad.', 'ar_desc' => 'سلطة بقدونس وبرغل وطماطم ونعناع.', 'price' => 3.50],
                    ['en' => 'Sambousek', 'ar' => 'سمبوسك', 'en_desc' => 'Golden pastry stuffed with spiced meat or cheese.', 'ar_desc' => 'عجينة ذهبية محشوة بلحم متبل أو جبنة.', 'price' => 5.00],
                ],
            ],
            'Main Courses' => [
                'ar' => 'أطباق رئيسية',
                'description_en' => 'Hearty signature dishes.',
                'description_ar' => 'أطباق رئيسية شهية.',
                'items' => [
                    ['en' => 'Grilled Chicken', 'ar' => 'دجاج مشوي', 'en_desc' => 'Marinated chicken breast, char-grilled with rice.', 'ar_desc' => 'صدر دجاج متبل مشوي على الفحم مع الأرز.', 'price' => 8.50],
                    ['en' => 'Lamb Kabsa', 'ar' => 'كبسة لحم', 'en_desc' => 'Arabic spiced rice with slow-cooked lamb.', 'ar_desc' => 'أرز بالبهارات العربية مع لحم مطبوخ ببطء.', 'price' => 12.00],
                    ['en' => 'Mixed Grill', 'ar' => 'مشاوي مشكلة', 'en_desc' => 'Assorted kebabs with grilled vegetables.', 'ar_desc' => 'تشكيلة كباب مع خضروات مشوية.', 'price' => 14.00],
                    ['en' => 'Grilled Salmon', 'ar' => 'سلمون مشوي', 'en_desc' => 'Atlantic salmon fillet with lemon butter sauce.', 'ar_desc' => 'فيليه سلمون أطلسي مع صلصة الزبدة والليمون.', 'price' => 13.50],
                ],
            ],
            'Burgers' => [
                'ar' => 'برغر',
                'description_en' => 'Hand-pressed patties, fresh buns.',
                'description_ar' => 'برغر طازج بصوصاتنا الخاصة.',
                'items' => [
                    ['en' => 'Classic Beef Burger', 'ar' => 'برغر لحم كلاسيكي', 'en_desc' => 'Angus beef patty, cheddar, lettuce, house sauce.', 'ar_desc' => 'قطعة لحم أنجوس، جبنة شيدر، خس وصلصة خاصة.', 'price' => 6.00],
                    ['en' => 'Crispy Chicken Burger', 'ar' => 'برغر دجاج مقرمش', 'en_desc' => 'Crunchy chicken fillet with coleslaw and mayo.', 'ar_desc' => 'فيليه دجاج مقرمش مع كول سلو ومايونيز.', 'price' => 5.50],
                    ['en' => 'Double Cheese Burger', 'ar' => 'برغر جبنة مزدوجة', 'en_desc' => 'Two beef patties, double cheddar, caramelized onion.', 'ar_desc' => 'قطعتا لحم مع جبنة شيدر مزدوجة وبصل مكرمل.', 'price' => 8.00],
                ],
            ],
            'Pizza' => [
                'ar' => 'بيتزا',
                'description_en' => 'Stone-baked thin crust.',
                'description_ar' => 'عجينة رقيقة مخبوزة على الحجر.',
                'items' => [
                    ['en' => 'Margherita', 'ar' => 'مارغريتا', 'en_desc' => 'Tomato, fresh mozzarella, basil, olive oil.', 'ar_desc' => 'طماطم، موزاريلا طازجة، ريحان وزيت زيتون.', 'price' => 5.50],
                    ['en' => 'Pepperoni', 'ar' => 'بيبروني', 'en_desc' => 'Spicy pepperoni with mozzarella and oregano.', 'ar_desc' => 'بيبروني حار مع موزاريلا وأوريجانو.', 'price' => 7.00],
                    ['en' => 'Vegetarian', 'ar' => 'خضار', 'en_desc' => 'Bell peppers, mushrooms, olives, corn.', 'ar_desc' => 'فلفل ألوان، مشروم، زيتون وذرة.', 'price' => 6.50],
                ],
            ],
            'Desserts' => [
                'ar' => 'حلويات',
                'description_en' => 'Sweet endings, made fresh daily.',
                'description_ar' => 'حلويات طازجة يومياً.',
                'items' => [
                    ['en' => 'Kunafa', 'ar' => 'كنافة', 'en_desc' => 'Crispy pastry, sweet cheese, pistachio, syrup.', 'ar_desc' => 'كنافة بالجبنة الحلوة والفستق والقطر.', 'price' => 3.50],
                    ['en' => 'Baklava', 'ar' => 'بقلاوة', 'en_desc' => 'Layered filo pastry with nuts and honey.', 'ar_desc' => 'رقائق عجين محشوة بالمكسرات والعسل.', 'price' => 3.00],
                    ['en' => 'Chocolate Lava Cake', 'ar' => 'كيك الشوكولاتة', 'en_desc' => 'Warm chocolate cake with a molten center.', 'ar_desc' => 'كيك شوكولاتة دافئ بحشوة سائلة.', 'price' => 4.50],
                ],
            ],
            'Drinks' => [
                'ar' => 'مشروبات',
                'description_en' => 'Fresh juices, coffee and soft drinks.',
                'description_ar' => 'عصائر طازجة وقهوة ومشروبات غازية.',
                'items' => [
                    ['en' => 'Fresh Orange Juice', 'ar' => 'عصير برتقال طازج', 'en_desc' => 'Squeezed to order, no added sugar.', 'ar_desc' => 'يُعصر عند الطلب دون سكر مضاف.', 'price' => 3.00],
                    ['en' => 'Mint Lemonade', 'ar' => 'ليمونادة بالنعناع', 'en_desc' => 'Fresh lemon with mint leaves.', 'ar_desc' => 'ليمون طازج مع أوراق النعناع.', 'price' => 2.50],
                    ['en' => 'Arabic Coffee', 'ar' => 'قهوة عربية', 'en_desc' => 'Cardamom-spiced, served with dates.', 'ar_desc' => 'قهوة عربية بالهيل تقدم مع التمر.', 'price' => 1.50],
                    ['en' => 'Bottled Water', 'ar' => 'ماء معدني', 'en_desc' => 'Still mineral water, 500ml.', 'ar_desc' => 'ماء معدني بدون غاز، 500 مل.', 'price' => 0.75],
                ],
            ],
        ];

        $sort = 0;

        foreach ($menu as $categoryEn => $category) {
            $menuCategory = MenuCategory::query()->create([
                'restaurant_id' => $restaurant->id,
                'name' => ['en' => $categoryEn, 'ar' => $category['ar']],
                'description' => [
                    'en' => $category['description_en'],
                    'ar' => $category['description_ar'],
                ],
                'sort_order' => $sort++,
                'is_active' => true,
            ]);

            foreach ($category['items'] as $itemIndex => $item) {
                MenuItem::query()->create([
                    'restaurant_id' => $restaurant->id,
                    'menu_category_id' => $menuCategory->id,
                    'name' => ['en' => $item['en'], 'ar' => $item['ar']],
                    'description' => ['en' => $item['en_desc'], 'ar' => $item['ar_desc']],
                    'price' => $item['price'],
                    'is_available' => true,
                    'is_active' => true,
                    'sort_order' => $itemIndex,
                ]);
            }
        }

        $this->seedBranchOverrides($restaurant);
    }

    /**
     * A few sparse override rows so the branch-override UI demos well
     * (plan §21.2): one item unavailable at one branch, one with a
     * per-branch price.
     */
    private function seedBranchOverrides(Restaurant $restaurant): void
    {
        $branches = Branch::query()->where('restaurant_id', $restaurant->id)->get();

        if ($branches->isEmpty()) {
            return;
        }

        $firstBranch = $branches->first();
        $secondBranch = $branches->get(1) ?? $firstBranch;

        $kunafa = MenuItem::query()
            ->whereHas('category', fn ($q) => $q->where('restaurant_id', $restaurant->id))
            ->where('name->en', 'Kunafa')
            ->first();

        if ($kunafa !== null) {
            MenuItemBranch::query()->create([
                'menu_item_id' => $kunafa->id,
                'branch_id' => $secondBranch->id,
                'price_override' => null,
                'is_available_override' => false,
            ]);
        }

        $water = MenuItem::query()
            ->whereHas('category', fn ($q) => $q->where('restaurant_id', $restaurant->id))
            ->where('name->en', 'Bottled Water')
            ->first();

        if ($water !== null) {
            MenuItemBranch::query()->create([
                'menu_item_id' => $water->id,
                'branch_id' => $firstBranch->id,
                'price_override' => 1.00,
                'is_available_override' => null,
            ]);
        }
    }
}
