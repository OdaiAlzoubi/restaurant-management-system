<?php

use App\Domains\QrSession\Enums\QrSessionStatus;
use App\Domains\QrSession\Models\QrSession;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;
use Database\Seeders\DemoRestaurantSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(DemoRestaurantSeeder::class);
    RateLimiter::clear('qr-scan');
});

function rmsStaffScanCookie(DiningTable $table): string
{
    return test()->get(route('qr.scan', $table->qr_token))
        ->getCookie(QrSession::SESSION_COOKIE)
        ->getValue();
}

function rmsSessionStaffUser(string $role, ?int $restaurantId = null, ?int $branchId = null): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => $restaurantId ?? Restaurant::query()->orderBy('id')->first()->id,
        'branch_id' => $branchId,
    ]);
    $user->assignRole($role);

    return $user;
}

it('lets an admin view the active session screen and close the session', function () {
    $table = DiningTable::orderBy('id')->first();
    $admin = rmsSessionStaffUser('admin', branchId: $table->branch_id);
    $raw = rmsStaffScanCookie($table);
    $session = QrSession::firstOrFail();

    $this->actingAs($admin)
        ->get(route('admin.tables.session.show', $table))
        ->assertOk()
        ->assertSee(__('tables.session_heading', ['table' => $table->table_number]), false)
        ->assertSee($table->branch->getTranslation('name', 'en'), false);

    $this->actingAs($admin)
        ->post(route('admin.tables.session.close', $table))
        ->assertRedirect()
        ->assertSessionHas('status', __('tables.session_closed', ['number' => $table->table_number]));

    expect($session->refresh()->status)->toBe(QrSessionStatus::Closed)
        ->and($session->closed_by_user_id)->toBe($admin->id)
        ->and($session->closed_at)->not->toBeNull()
        ->and(strlen($raw))->toBe(64);
});

it('lets a view-tables-only role see but never close a session', function () {
    $table = DiningTable::orderBy('id')->first();
    rmsStaffScanCookie($table);
    $waiter = rmsSessionStaffUser('waiter', branchId: $table->branch_id);

    $this->actingAs($waiter)
        ->get(route('admin.tables.session.show', $table))
        ->assertOk();

    $this->actingAs($waiter)
        ->post(route('admin.tables.session.close', $table))
        ->assertForbidden();

    expect(QrSession::first()->refresh()->status)->toBe(QrSessionStatus::Active);
});

it('denies the session screen to roles without any table permission', function () {
    $table = DiningTable::orderBy('id')->first();
    rmsStaffScanCookie($table);
    $kitchen = rmsSessionStaffUser('kitchen_staff', branchId: $table->branch_id);

    $this->actingAs($kitchen)
        ->get(route('admin.tables.session.show', $table))
        ->assertForbidden();
});

it('rejects staff from another restaurant on the session screen and close action', function () {
    $table = DiningTable::orderBy('id')->first();
    rmsStaffScanCookie($table);
    $foreignAdmin = rmsSessionStaffUser('admin', Restaurant::factory()->create()->id);

    $this->actingAs($foreignAdmin)
        ->get(route('admin.tables.session.show', $table))
        ->assertForbidden();

    $this->actingAs($foreignAdmin)
        ->post(route('admin.tables.session.close', $table))
        ->assertForbidden();

    expect(QrSession::first()->refresh()->status)->toBe(QrSessionStatus::Active);
});

it('shows an empty state when the table has no active session', function () {
    $table = DiningTable::orderBy('id')->skip(1)->first();
    $admin = rmsSessionStaffUser('admin');

    $this->actingAs($admin)
        ->get(route('admin.tables.session.show', $table))
        ->assertOk()
        ->assertSee(__('tables.session_none'));
});
