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

it('renders the localized dashboard in the requested language and direction', function (string $locale, string $dir, string $nav) {
    $response = $this->actingAs(localeUser())->get("/{$locale}/dashboard");

    $response->assertOk()
        ->assertSee("<html lang=\"{$locale}\" dir=\"{$dir}\"", false)
        ->assertSee($nav, false);
})->with([
    'english' => ['en', 'ltr', 'Dashboard'],
    'arabic' => ['ar', 'rtl', 'لوحة التحكم'],
]);

it('stores the url prefix locale in the session', function () {
    $this->actingAs(localeUser())->get('/ar/dashboard')->assertOk();

    expect(session('locale'))->toBe('ar');
});

it('keeps public customer routes unprefixed', function () {
    $this->get('/menu')->assertNotFound();
    $this->get('/menu/some-slug')->assertNotFound();
    $this->get('/qr/some-token')->assertNotFound();
});

it('switches public page language via the lang query parameter', function () {
    $response = $this->get('/login?lang=ar');

    $response->assertOk()
        ->assertSee('سجّل الدخول إلى حسابك', false);

    expect(session('locale'))->toBe('ar');
});

it('generates the alternate locale link for the language switcher', function (string $locale, string $target, string $label) {
    $response = $this->actingAs(localeUser())->get("/{$locale}/dashboard");

    $response->assertOk()
        ->assertSee("hreflang=\"{$target}\"", false)
        ->assertSee("/{$target}/dashboard", false)
        ->assertSee("</i>{$label}", false);
})->with([
    'from english to arabic' => ['en', 'ar', 'AR'],
    'from arabic to english' => ['ar', 'en', 'EN'],
]);

it('persists the selected locale to the authenticated user', function () {
    $user = localeUser();
    $user->forceFill(['locale' => 'en'])->save();

    $this->actingAs($user)->get('/ar/dashboard')->assertOk();

    expect($user->fresh()->locale)->toBe('ar');
});

it('logs a user in on their saved locale', function () {
    $user = localeUser();
    $user->forceFill(['locale' => 'ar'])->save();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect('/ar/dashboard');

    expect(session('locale'))->toBe('ar');
});

it('keeps an explicit language chosen on the login page after login', function () {
    $user = localeUser();
    $user->forceFill(['locale' => 'en'])->save();

    $this->get('/login?lang=ar');

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect('/ar/dashboard');
});
