<?php

namespace Database\Seeders;

use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Models\Restaurant;
use App\Domains\Restaurant\Services\QrCodeGeneratorService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoRestaurantSeeder extends Seeder
{
    public function run(): void
    {
        $restaurant = Restaurant::firstOrCreate(
            ['slug' => 'demo-restaurant'],
            [
                'name' => ['en' => 'Demo Restaurant', 'ar' => 'مطعم تجريبي'],
                'default_locale' => 'en',
                'supported_locales' => ['en', 'ar'],
                'currency_code' => 'USD',
                'tax_rate' => 5.00,
                'service_charge_rate' => 10.00,
                'is_active' => true,
            ]
        );

        $branch = $restaurant->branches()->where('name->en', 'Downtown')->first()
            ?? $restaurant->branches()->create([
                'name' => ['en' => 'Downtown', 'ar' => 'وسط البلد'],
                'address' => '1 Main Street',
                'phone' => '+1 555-0100',
                'timezone' => 'UTC',
                'is_active' => true,
            ]);

        if ($branch->tables()->exists()) {
            return;
        }

        $qr = app(QrCodeGeneratorService::class);

        foreach ([4, 2, 4, 2, 4, 2, 4, 2] as $index => $seats) {
            $token = Str::random(48);
            $table = new DiningTable([
                'table_number' => (string) ($index + 1),
                'qr_token' => $token,
            ]);

            $branch->tables()->create([
                'restaurant_id' => $restaurant->id,
                'table_number' => (string) ($index + 1),
                'qr_token' => $token,
                'qr_image_path' => $qr->generate($table),
                'seats_count' => $seats,
                'status' => 'available',
            ]);
        }
    }
}