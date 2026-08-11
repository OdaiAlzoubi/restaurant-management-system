<?php

use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->restaurant = Restaurant::factory()->create();
});

function deactivationStaffUser(string $role, int $restaurantId): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => $restaurantId,
    ]);
    $user->assignRole($role);

    return $user;
}

it('kicks a deactivated user out on their next request', function () {
    $target = deactivationStaffUser('waiter', $this->restaurant->id);

    $this->post('/login', [
        'email' => $target->email,
        'password' => 'password',
    ])->assertRedirect('/en/waiter');

    expect(auth()->id())->toBe($target->id);

    $admin = deactivationStaffUser('admin', $this->restaurant->id);

    $this->withSession(['auth.password_confirmed_at' => now()->timestamp])
        ->actingAs($admin)
        ->post(route('admin.users.deactivate', $target))
        ->assertRedirect(route('admin.users.index'));

    expect($target->refresh()->is_active)->toBeFalse();

    $this->actingAs($target)
        ->get('/en/waiter')
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', __('auth.account_deactivated'));

    expect(auth()->check())->toBeFalse();
});

it('rejects a live session once is_active flips directly in the database', function () {
    $user = deactivationStaffUser('waiter', $this->restaurant->id);

    $this->actingAs($user)->get('/en/waiter')->assertOk();

    $user->forceFill(['is_active' => false])->save();

    $this->get('/en/waiter')
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', __('auth.account_deactivated'));

    expect(auth()->check())->toBeFalse();
});
