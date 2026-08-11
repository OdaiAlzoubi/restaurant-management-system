<?php

use App\Domains\Auth\Actions\UpdateUserStatusAction;
use App\Domains\Auth\Events\UserStatusChanged;
use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Exceptions\DomainException;
use App\Shared\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Event::fake([UserStatusChanged::class]);
    $this->restaurantA = Restaurant::factory()->create();
    $this->restaurantB = Restaurant::factory()->create();
});

function statusTarget(string $role, ?int $restaurantId = null): User
{
    $user = User::factory()->create(['restaurant_id' => $restaurantId]);
    $user->assignRole($role);

    return $user;
}

function createSessionRow(User $user): void
{
    DB::table('sessions')->insert([
        'id' => Str::random(40),
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'pest',
        'payload' => 'payload',
        'last_activity' => now()->timestamp,
    ]);
}

it('deactivates a user and deletes their session rows', function () {
    $admin = statusTarget('admin', $this->restaurantA->id);
    $target = statusTarget('waiter', $this->restaurantA->id);
    $other = statusTarget('cashier', $this->restaurantA->id);
    createSessionRow($target);
    createSessionRow($other);

    app(UpdateUserStatusAction::class)->update($target, false, $admin);

    expect($target->fresh()->is_active)->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $target->id)->count())->toBe(0)
        ->and(DB::table('sessions')->where('user_id', $other->id)->count())->toBe(1);

    Event::assertDispatched(UserStatusChanged::class, function (UserStatusChanged $event) use ($target, $admin) {
        return $event->user->is($target)
            && $event->isActive === false
            && $event->actor?->is($admin);
    });
});

it('reactivates a deactivated user and keeps their sessions', function () {
    $admin = statusTarget('admin', $this->restaurantA->id);
    $target = statusTarget('waiter', $this->restaurantA->id);
    $target->forceFill(['is_active' => false])->save();
    createSessionRow($target);

    app(UpdateUserStatusAction::class)->update($target, true, $admin);

    expect($target->fresh()->is_active)->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $target->id)->count())->toBe(1);

    Event::assertDispatched(UserStatusChanged::class, function (UserStatusChanged $event) use ($target, $admin) {
        return $event->user->is($target)
            && $event->isActive === true
            && $event->actor?->is($admin);
    });
});

it('rejects changing your own status', function () {
    $admin = statusTarget('admin', $this->restaurantA->id);

    expect(fn () => app(UpdateUserStatusAction::class)->update($admin, false, $admin))
        ->toThrow(DomainException::class);

    expect($admin->fresh()->is_active)->toBeTrue();

    Event::assertNotDispatched(UserStatusChanged::class);
});

it('rejects deactivating a user with a higher role', function () {
    $waiter = statusTarget('waiter', $this->restaurantA->id);
    $admin = statusTarget('admin', $this->restaurantA->id);

    expect(fn () => app(UpdateUserStatusAction::class)->update($admin, false, $waiter))
        ->toThrow(DomainException::class);

    expect($admin->fresh()->is_active)->toBeTrue();
});

it('rejects a non-super admin changing a super admin status', function () {
    $admin = statusTarget('admin', $this->restaurantA->id);
    $super = statusTarget('super_admin', $this->restaurantA->id);

    expect(fn () => app(UpdateUserStatusAction::class)->update($super, false, $admin))
        ->toThrow(DomainException::class);

    expect($super->fresh()->is_active)->toBeTrue();
});

it('lets a super admin deactivate another super admin', function () {
    $superA = statusTarget('super_admin');
    $superB = statusTarget('super_admin', $this->restaurantA->id);

    app(UpdateUserStatusAction::class)->update($superB, false, $superA);

    expect($superB->fresh()->is_active)->toBeFalse();
});

it('rejects status changes across restaurants', function () {
    $admin = statusTarget('admin', $this->restaurantA->id);
    $foreign = statusTarget('waiter', $this->restaurantB->id);

    expect(fn () => app(UpdateUserStatusAction::class)->update($foreign, false, $admin))
        ->toThrow(DomainException::class);

    expect($foreign->fresh()->is_active)->toBeTrue();
});
