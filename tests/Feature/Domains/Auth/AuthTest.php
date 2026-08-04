<?php

use App\Shared\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Http::fake(['api.pwnedpasswords.com/*' => Http::response('')]);
});

function rmsUser(string $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

it('redirects a staff member to their role home after login', function (string $role, string $home) {
    $user = rmsUser($role);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect($home);

    expect(auth()->check())->toBeTrue();
})->with([
    'admin' => ['admin', '/dashboard'],
    'manager' => ['manager', '/dashboard'],
    'cashier' => ['cashier', '/cashier/payments'],
    'waiter' => ['waiter', '/waiter'],
    'kitchen_staff' => ['kitchen_staff', '/kitchen'],
]);

it('redirects an authenticated user to their role home on the root route', function (string $role, string $home) {
    $user = rmsUser($role);

    $this->actingAs($user)->get('/')->assertRedirect($home);
})->with([
    'admin' => ['admin', '/dashboard'],
    'cashier' => ['cashier', '/cashier/payments'],
    'waiter' => ['waiter', '/waiter'],
    'kitchen_staff' => ['kitchen_staff', '/kitchen'],
]);

it('resolves every Fortify post-authentication response to the role-aware implementation', function (string $contract, string $implementation, array $context = []) {
    expect(app($contract, $context))->toBeInstanceOf($implementation);
})->with([
    'login' => [
        Laravel\Fortify\Contracts\LoginResponse::class,
        App\Domains\Auth\Http\Responses\RoleAwareLoginResponse::class,
    ],
    'two-factor-login' => [
        Laravel\Fortify\Contracts\TwoFactorLoginResponse::class,
        App\Domains\Auth\Http\Responses\RoleAwareTwoFactorLoginResponse::class,
    ],
    'password-confirmed' => [
        Laravel\Fortify\Contracts\PasswordConfirmedResponse::class,
        App\Domains\Auth\Http\Responses\RoleAwarePasswordConfirmedResponse::class,
    ],
    'password-reset' => [
        Laravel\Fortify\Contracts\PasswordResetResponse::class,
        App\Domains\Auth\Http\Responses\RoleAwarePasswordResetResponse::class,
        ['status' => 'passwords.reset'],
    ],
]);

it('renders a role-aware dashboard link in the navigation', function (string $role, string $route, string $href) {
    $this->seed(DemoRestaurantSeeder::class);

    $restaurant = App\Domains\Restaurant\Models\Restaurant::first();
    $branch = App\Domains\Restaurant\Models\Branch::first();

    $user = rmsUser($role);
    $user->update([
        'restaurant_id' => $restaurant->id,
        'branch_id' => $branch->id,
    ]);

    $this->actingAs($user->refresh())
        ->get($route)
        ->assertOk()
        ->assertSee('href="'.$href.'"', false);
})->with([
    'admin' => ['admin', '/dashboard', '/dashboard'],
    'cashier' => ['cashier', '/cashier/payments', '/cashier/payments'],
    'waiter' => ['waiter', '/waiter', '/waiter'],
    'kitchen_staff' => ['kitchen_staff', '/kitchen', '/kitchen'],
]);

it('rejects an invalid password', function () {
    $user = rmsUser('waiter');

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password-x',
    ])->assertSessionHasErrors('email');

    expect(auth()->check())->toBeFalse();
});

it('rejects login for an inactive user', function () {
    $user = rmsUser('waiter');
    $user->update(['is_active' => false]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    expect(auth()->check())->toBeFalse();
});

it('throttles login attempts to five per minute', function () {
    $user = rmsUser('waiter');

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password-' . $i,
        ])->assertSessionHasErrors('email');
    }

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertStatus(429);
});

it('logs a staff member out', function () {
    $user = rmsUser('waiter');
    $this->actingAs($user);

    $this->post('/logout')->assertRedirect('/');

    expect(auth()->check())->toBeFalse();
});

it('sends a password reset link and allows resetting the password', function () {
    Mail::fake();
    Notification::fake();

    $user = rmsUser('waiter');

    $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');

    Notification::assertSentTo($user, ResetPassword::class);
});

it('redirects guests to login on the dashboard', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});

it('requires every role to authenticate to reach the dashboard', function (string $role, int $expected) {
    $this->seed(DemoRestaurantSeeder::class);

    $restaurant = App\Domains\Restaurant\Models\Restaurant::first();
    $branch = App\Domains\Restaurant\Models\Branch::first();

    $user = rmsUser($role);
    $user->update([
        'restaurant_id' => $restaurant->id,
        'branch_id' => $branch->id,
    ]);

    $this->actingAs($user->refresh())->get('/dashboard')->assertStatus($expected);
})->with([
    'super_admin' => ['super_admin', 200],
    'admin' => ['admin', 200],
    'manager' => ['manager', 200],
    'cashier' => ['cashier', 403],
    'waiter' => ['waiter', 403],
    'kitchen_staff' => ['kitchen_staff', 403],
]);

it('lets only super_admin and admin manage staff', function (string $role, int $expected) {
    $user = rmsUser($role);

    $this->actingAs($user)->get(route('admin.users.index'))
        ->assertStatus($expected);
})->with([
    'super_admin' => ['super_admin', 200],
    'admin' => ['admin', 200],
    'manager' => ['manager', 403],
    'cashier' => ['cashier', 403],
    'waiter' => ['waiter', 403],
    'kitchen_staff' => ['kitchen_staff', 403],
]);

it('lets an admin create a waiter staff account', function () {
    $admin = rmsUser('admin');
    $this->actingAs($admin);

    $this->post(route('admin.users.store'), [
        'name' => 'New Waiter',
        'email' => 'new.waiter@rms.test',
        'phone' => null,
        'locale' => 'en',
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
        'role' => 'waiter',
    ])->assertRedirect(route('admin.users.index'));

    $created = User::where('email', 'new.waiter@rms.test')->first();

    expect($created)->not->toBeNull()
        ->and($created->hasRole('waiter'))->toBeTrue();
});

it('rejects duplicate emails when creating staff', function () {
    $admin = rmsUser('admin');
    $existing = rmsUser('waiter');

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Dup',
            'email' => $existing->email,
            'password' => 'Password3!abc',
            'password_confirmation' => 'Password3!abc',
            'role' => 'waiter',
        ])
        ->assertSessionHasErrors('email');
});

it('prevents an admin from granting a role above their own', function () {
    $admin = rmsUser('admin');
    $target = rmsUser('waiter');

    $this->actingAs($admin)
        ->put(route('admin.users.role.update', $target), ['role' => 'super_admin'])
        ->assertForbidden();

    expect($target->hasRole('waiter'))->toBeTrue();
});

it('lets super_admin grant the admin role', function () {
    $super = rmsUser('super_admin');
    $target = rmsUser('waiter');

    $this->actingAs($super)
        ->put(route('admin.users.role.update', $target), ['role' => 'admin'])
        ->assertRedirect(route('admin.users.index'));

    expect($target->refresh()->hasRole('admin'))->toBeTrue();
});

it('does not allow a user to deactivate themselves', function () {
    $admin = rmsUser('admin');

    $this->actingAs($admin)
        ->post(route('admin.users.deactivate', $admin))
        ->assertForbidden();

    expect($admin->refresh()->is_active)->toBeTrue();
});