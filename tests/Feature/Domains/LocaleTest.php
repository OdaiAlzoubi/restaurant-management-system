<?php

use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function localeUser(): User
{
    $restaurant = Restaurant::factory()->create();
    $user = User::factory()->create(['is_active' => true, 'restaurant_id' => $restaurant->id]);
    $user->assignRole('admin');

    return $user;
}

it('redirects an authenticated user from unprefixed dashboard to the session locale', function () {
    $this->actingAs(localeUser())->get('/dashboard')->assertRedirect('/en/dashboard');
});

it('redirects an authenticated user with ar session to the arabic prefixed dashboard', function () {
    $this->actingAs(localeUser())
        ->withSession(['locale' => 'ar'])
        ->get('/dashboard')
        ->assertRedirect('/ar/dashboard');
});

it('renders the localized dashboard for an authenticated user', function (string $locale) {
    $this->actingAs(localeUser())
        ->get("/{$locale}/dashboard")
        ->assertOk();
})->with(['en', 'ar']);

it('keeps public customer routes unprefixed', function () {
    $this->get('/menu')->assertStatus(302);
    $this->get('/qr/some-token')->assertNotFound();
});

it('switches public page language via the lang query parameter', function () {
    $response = $this->get('/login?lang=ar');
    $response->assertOk();
    expect(session('locale'))->toBe('ar');
});
