<?php

use App\Domains\QrSession\Models\QrSession;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;
use Database\Seeders\DemoMenuSeeder;
use Database\Seeders\DemoRestaurantSeeder;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(DemoRestaurantSeeder::class);
    $this->seed(DemoMenuSeeder::class);
});

function rmsRateLimitUser(string $role): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => Restaurant::first()->id,
        'branch_id' => Branch::first()->id,
    ]);
    $user->assignRole($role);

    return $user;
}

it('caps customer order placement at ten per qr session', function () {
    $table = DiningTable::first();
    $cookie = test()->get(route('qr.scan', $table->qr_token))
        ->getCookie(QrSession::SESSION_COOKIE)
        ->getValue();

    $payload = ['items' => []];

    for ($i = 0; $i < 10; $i++) {
        test()->withCookie(QrSession::SESSION_COOKIE, $cookie)->post(route('orders.store'), $payload);
    }

    test()->withCookie(QrSession::SESSION_COOKIE, $cookie)
        ->post(route('orders.store'), $payload)
        ->assertStatus(429);
});

it('caps polling endpoints at sixty per minute', function () {
    $waiter = rmsRateLimitUser('waiter');
    $this->actingAs($waiter);

    for ($i = 0; $i < 60; $i++) {
        $this->get(route('waiter.tables.data'))->assertOk();
    }

    $this->get(route('waiter.tables.data'))->assertStatus(429);
});

it('caps rapid qr scans per ip', function () {
    $table = DiningTable::first();

    for ($i = 0; $i < 30; $i++) {
        $this->get(route('qr.scan', $table->qr_token));
    }

    $this->get(route('qr.scan', $table->qr_token))->assertStatus(429);
});
