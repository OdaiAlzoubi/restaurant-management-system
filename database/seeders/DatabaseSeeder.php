<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);
        $this->call(DemoRestaurantSeeder::class);

        $this->scopeDemoUsersToRestaurant();

        $this->call(MenuSeeder::class);
    }

    private function scopeDemoUsersToRestaurant(): void
    {
        $restaurant = \App\Domains\Restaurant\Models\Restaurant::query()->first();
        $branch = \App\Domains\Restaurant\Models\Branch::query()->first();

        if ($restaurant === null || $branch === null) {
            return;
        }

        \App\Shared\Models\User::query()
            ->whereIn('email', ['waiter@rms.test', 'kitchen@rms.test'])
            ->update([
                'restaurant_id' => $restaurant->id,
                'branch_id' => $branch->id,
            ]);
    }
}