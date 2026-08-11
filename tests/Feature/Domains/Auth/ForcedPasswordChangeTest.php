<?php

use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Http::fake(['api.pwnedpasswords.com/*' => Http::response('')]);
});

function forcedChangeUser(): User
{
    $user = User::factory()->create([
        'password_changed_at' => null,
        'restaurant_id' => Restaurant::factory()->create()->id,
    ]);
    $user->assignRole('admin');

    return $user;
}

it('redirects a user with no password change to the change page', function () {
    $user = forcedChangeUser();

    $this->actingAs($user)
        ->get('/en/dashboard')
        ->assertRedirect(route('password.change'));
});

it('renders the change page with the forced-change banner', function () {
    $user = forcedChangeUser();

    $this->actingAs($user)->get(route('password.change'))
        ->assertOk()
        ->assertSee(__('auth.must_change_password_banner'));
});

it('does not show the banner once the password has been changed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('password.change'))
        ->assertOk()
        ->assertDontSee(__('auth.must_change_password_banner'));
});

it('does not redirect the change page to itself', function () {
    $user = forcedChangeUser();

    $this->actingAs($user)->get(route('password.change'))->assertOk();
});

it('clears the forced change after updating the password', function () {
    $user = forcedChangeUser();

    $this->actingAs($user)->get(route('password.change'))->assertOk();

    $this->withHeader('Referer', route('password.change'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'NewStrongPass123!',
            'password_confirmation' => 'NewStrongPass123!',
        ])
        ->assertRedirect(route('password.change'))
        ->assertSessionHas('status');

    expect(Hash::check('NewStrongPass123!', $user->refresh()->password))->toBeTrue()
        ->and($user->password_changed_at)->not->toBeNull();

    $this->get('/en/dashboard')->assertStatus(200);
});

it('rejects a wrong current password without clearing the forced change', function () {
    $user = forcedChangeUser();

    $this->actingAs($user)
        ->put(route('user-password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'NewStrongPass123!',
            'password_confirmation' => 'NewStrongPass123!',
        ])
        ->assertSessionHasErrors('current_password');

    expect($user->refresh()->password_changed_at)->toBeNull();
});

it('lets a forced user log out without the change page', function () {
    $user = forcedChangeUser();
    $this->actingAs($user);

    $this->post('/logout')->assertRedirect('/');

    expect(auth()->check())->toBeFalse();
});
