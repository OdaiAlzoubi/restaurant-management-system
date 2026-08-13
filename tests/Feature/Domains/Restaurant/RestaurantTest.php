<?php

use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;
use Database\Seeders\DemoRestaurantSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    RateLimiter::clear('qr-scan');
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('public');
    $this->seed(DemoRestaurantSeeder::class);
});

function rmsRestaurantUser(string $role, ?Restaurant $restaurant = null, ?int $branchId = null): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => ($restaurant ?? Restaurant::query()->orderBy('id')->first())->id,
        'branch_id' => $branchId,
    ]);
    $user->assignRole($role);

    return $user;
}

function rmsConfirmedRestaurantUser(string $role, ?Restaurant $restaurant = null, ?int $branchId = null): User
{
    $user = rmsRestaurantUser($role, $restaurant, $branchId);

    test()->withSession(['auth.password_confirmed_at' => now()->timestamp])->actingAs($user);

    return $user;
}

function rmsRestaurantPayload(array $overrides = []): array
{
    return array_merge([
        'name' => ['en' => 'Uptown', 'ar' => 'أبتاون'],
        'address' => '2 Uptown Ave',
        'phone' => '+1 555-0200',
        'timezone' => 'UTC',
        'is_active' => true,
    ], $overrides);
}

it('lets super_admin create a branch with a translatable name and an uppercase code', function () {
    $this->actingAs(rmsRestaurantUser('super_admin'));

    $this->post(route('admin.branches.store'), rmsRestaurantPayload(['code' => 'brn5021']))
        ->assertRedirect(route('admin.branches.index'));

    $branch = Branch::where('restaurant_id', Restaurant::first()->id)
        ->where('name->en', 'Uptown')
        ->first();

    expect($branch)->not->toBeNull()
        ->and($branch->getTranslation('name', 'en'))->toBe('Uptown')
        ->and($branch->getTranslation('name', 'ar'))->toBe('أبتاون')
        ->and($branch->code)->toBe('BRN5021');
});

it('rejects a duplicate branch code within the same restaurant', function () {
    $this->actingAs(rmsRestaurantUser('super_admin'));

    $this->post(route('admin.branches.store'), rmsRestaurantPayload(['code' => 'BRN5050']))
        ->assertRedirect(route('admin.branches.index'));

    $this->post(route('admin.branches.store'), rmsRestaurantPayload([
        'name' => ['en' => 'Duplicate', 'ar' => 'مكرر'],
        'code' => 'brn5050',
    ]))->assertSessionHasErrors('code');

    expect(Branch::where('name->en', 'Duplicate')->exists())->toBeFalse();
});

it('allows the same branch code in a different restaurant', function () {
    $branch = Branch::first();
    $other = Restaurant::factory()->create();

    $branchB = Branch::factory()->forRestaurant($other)->create(['code' => $branch->code]);

    expect($branchB->code)->toBe($branch->code)
        ->and(Branch::where('code', $branch->code)->count())->toBe(2);
});

it('lets admin create a table with a server-generated qr token', function () {
    $admin = rmsRestaurantUser('admin');
    $branch = Branch::first();
    $forged = Str::random(48);

    $this->actingAs($admin)
        ->post(route('admin.tables.store', $branch), [
            'table_number' => '10',
            'seats_count' => 4,
            'qr_token' => $forged,
        ])
        ->assertRedirect(route('admin.tables.index', $branch));

    $table = DiningTable::where('branch_id', $branch->id)
        ->where('table_number', '10')
        ->first();

    expect($table)->not->toBeNull()
        ->and(strlen($table->qr_token))->toBe(48)
        ->and($table->qr_token)->not->toBe($forged)
        ->and($table->qr_image_path)->toBeNull();
});

it('creates unique qr tokens across multiple table creations', function () {
    $admin = rmsRestaurantUser('admin');
    $branch = Branch::first();

    $tokens = [];

    foreach ([11, 12, 13] as $number) {
        $this->actingAs($admin)
            ->post(route('admin.tables.store', $branch), [
                'table_number' => (string) $number,
                'seats_count' => 2,
            ])
            ->assertRedirect(route('admin.tables.index', $branch));

        $tokens[] = DiningTable::where('branch_id', $branch->id)
            ->where('table_number', (string) $number)
            ->firstOrFail()
            ->qr_token;
    }

    expect(count(array_unique($tokens)))->toBe(3);
});

it('rejects a duplicate table number within the same branch', function () {
    $admin = rmsRestaurantUser('admin');
    $branch = Branch::first();
    $existing = DiningTable::first();

    $this->actingAs($admin)
        ->post(route('admin.tables.store', $branch), [
            'table_number' => $existing->table_number,
            'seats_count' => 4,
        ])
        ->assertSessionHasErrors('table_number');
});

it('allows the same table number in different branches', function () {
    $super = rmsRestaurantUser('super_admin');
    $this->actingAs($super);

    $branch = Branch::first();

    $this->post(route('admin.branches.store'), rmsRestaurantPayload([
        'name' => ['en' => 'Second Branch', 'ar' => 'فرع ثانٍ'],
        'code' => 'BRN5099',
    ]))->assertRedirect(route('admin.branches.index'));

    $second = Branch::where('name->en', 'Second Branch')->first();

    $this->post(route('admin.tables.store', $branch), [
        'table_number' => '99',
        'seats_count' => 4,
    ])->assertSessionHasNoErrors();

    $this->post(route('admin.tables.store', $second), [
        'table_number' => '99',
        'seats_count' => 4,
    ])->assertRedirect(route('admin.tables.index', $second));

    expect(DiningTable::where('table_number', '99')->count())->toBe(2);
});

it('serves the table qr code preview as svg to an authorized admin', function () {
    $admin = rmsRestaurantUser('admin');
    $table = DiningTable::first();

    $response = $this->actingAs($admin)->get(route('admin.tables.qr.preview', $table));

    $response->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml');

    expect(Str::startsWith($response->getContent(), '<svg'))->toBeTrue();
});

it('serves the table qr code download as a png attachment', function () {
    $admin = rmsRestaurantUser('admin');
    $table = DiningTable::first();

    $response = $this->actingAs($admin)->get(route('admin.tables.qr.download', $table));

    $response->assertOk();

    expect($response->headers->get('content-type'))->toContain('image/png')
        ->and($response->headers->get('content-disposition'))->toContain('attachment')
        ->and($response->headers->get('content-disposition'))->toContain('table-'.$table->id.'.png');
});

it('regenerates a table qr after password confirmation and invalidates the old token', function () {
    $admin = rmsConfirmedRestaurantUser('admin');
    $table = DiningTable::first();
    $oldToken = $table->qr_token;

    $this->post(route('admin.tables.qr.regenerate', $table))
        ->assertRedirect(route('admin.tables.index', $table->branch_id));

    $table->refresh();

    expect($table->qr_token)->not->toBe($oldToken)
        ->and(strlen($table->qr_token))->toBe(48);

    $this->get(route('qr.scan', $oldToken))->assertNotFound();

    $this->get(route('qr.scan', $table->qr_token))
        ->assertRedirect(route('menu.public', ['branch' => $table->branch_id]));
});

it('lets users confirm their password through the fortify flow before regenerating', function () {
    $admin = rmsRestaurantUser('admin');
    $table = DiningTable::first();

    $this->actingAs($admin)
        ->post(route('admin.tables.qr.regenerate', $table))
        ->assertRedirect(route('password.confirm'));

    $this->post(route('password.confirm.store'), ['password' => 'password']);

    $this->post(route('admin.tables.qr.regenerate', $table))
        ->assertRedirect(route('admin.tables.index', $table->branch_id));

    expect(strlen($table->refresh()->qr_token))->toBe(48);
});

it('blocks manager from regenerating a qr but lets them edit the table', function () {
    $table = DiningTable::first();

    $manager = rmsConfirmedRestaurantUser('manager', null, null);

    $this->post(route('admin.tables.qr.regenerate', $table))->assertForbidden();

    $this->patch(route('admin.tables.update', $table), [
        'table_number' => $table->table_number,
        'seats_count' => 6,
        'status' => 'available',
    ])->assertRedirect(route('admin.tables.index', $table->branch_id));

    expect($table->refresh()->seats_count)->toBe(6)
        ->and($table->qr_token)->not->toBeNull();
});

it('deactivates and reactivates a table through the endpoints', function () {
    $admin = rmsRestaurantUser('admin');
    $table = DiningTable::first();

    $this->actingAs($admin)
        ->post(route('admin.tables.deactivate', $table))
        ->assertRedirect(route('admin.tables.index', $table->branch_id));

    expect($table->refresh()->status)->toBe('inactive');

    $this->post(route('admin.tables.activate', $table))
        ->assertRedirect(route('admin.tables.index', $table->branch_id));

    expect($table->refresh()->status)->toBe('available');
});

it('round-trips status_reason through the table update endpoint', function () {
    $admin = rmsRestaurantUser('admin');
    $table = DiningTable::first();

    $this->actingAs($admin)
        ->patch(route('admin.tables.update', $table), [
            'table_number' => $table->table_number,
            'seats_count' => $table->seats_count,
            'status' => 'inactive',
            'status_reason' => 'Under repair',
        ])
        ->assertRedirect(route('admin.tables.index', $table->branch_id));

    expect($table->refresh()->status)->toBe('inactive')
        ->and($table->status_reason)->toBe('Under repair');
});

it('activates and deactivates a branch through the endpoints', function () {
    $admin = rmsRestaurantUser('admin');
    $branch = Branch::first();

    $this->actingAs($admin)
        ->post(route('admin.branches.deactivate', $branch))
        ->assertStatus(302);

    expect($branch->refresh()->is_active)->toBeFalse();

    $this->post(route('admin.branches.activate', $branch))
        ->assertStatus(302);

    expect($branch->refresh()->is_active)->toBeTrue();
});

it('blocks waiter from the branches area', function () {
    $waiter = rmsRestaurantUser('waiter');

    $this->actingAs($waiter)->get(route('admin.branches.index'))->assertForbidden();
});

it('lets a restaurant-scoped manager create tables but not branches', function () {
    $manager = rmsRestaurantUser('manager');
    $branch = Branch::first();

    $this->actingAs($manager)
        ->post(route('admin.tables.store', $branch), [
            'table_number' => '12',
            'seats_count' => 2,
        ])
        ->assertRedirect(route('admin.tables.index', $branch));

    expect(DiningTable::where('table_number', '12')->exists())->toBeTrue();

    $this->actingAs($manager)
        ->post(route('admin.branches.store'), rmsRestaurantPayload([
            'name' => ['en' => 'Nope', 'ar' => 'لا'],
            'code' => 'BRN-777',
        ]))
        ->assertForbidden();

    expect(Branch::where('name->en', 'Nope')->exists())->toBeFalse();
});

it('denies table management to users without a restaurant scope', function () {
    $branch = Branch::first();

    $unscoped = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => null,
        'branch_id' => null,
    ]);
    $unscoped->assignRole('admin');

    $this->actingAs($unscoped)
        ->post(route('admin.tables.store', $branch), [
            'table_number' => '13',
            'seats_count' => 2,
        ])
        ->assertForbidden();
});

it('scopes branch and table access to the actor restaurant', function () {
    $other = Restaurant::factory()->create();
    $otherBranch = Branch::factory()->forRestaurant($other)->create();
    $homeTable = DiningTable::first();

    $admin = rmsRestaurantUser('admin', $other, $otherBranch->id);

    $this->actingAs($admin)
        ->get(route('admin.branches.edit', $homeTable->branch))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('admin.tables.qr.preview', $homeTable))
        ->assertForbidden();

    $this->actingAs($admin)
        ->patch(route('admin.tables.update', $homeTable), [
            'table_number' => $homeTable->table_number,
            'seats_count' => 4,
            'status' => 'available',
        ])
        ->assertForbidden();
});

it('lets an admin view the restaurant settings screen', function () {
    $admin = rmsRestaurantUser('admin');

    $this->actingAs($admin)
        ->get(route('admin.restaurant.show'))
        ->assertOk()
        ->assertSee('Tax rate')
        ->assertSee('Service charge rate');
});

it('blocks a manager from the restaurant settings screen', function () {
    $manager = rmsRestaurantUser('manager');

    $this->actingAs($manager)
        ->get(route('admin.restaurant.show'))
        ->assertForbidden();
});

it('lets an admin update restaurant settings and persists the changes', function () {
    $admin = rmsRestaurantUser('admin');

    $this->actingAs($admin)
        ->patch(route('admin.restaurant.update'), [
            'name' => ['en' => 'Demo Restaurant Renamed', 'ar' => 'مطعم تجريبي'],
            'currency_code' => 'SAR',
            'timezone' => 'Asia/Riyadh',
            'is_active' => true,
            'tax_rate' => '12.50',
            'service_charge_rate' => '7.00',
            'default_locale' => 'en',
            'supported_locales' => ['en', 'ar'],
        ])
        ->assertRedirect(route('admin.restaurant.show'));

    $restaurant = Restaurant::first()->refresh();

    expect($restaurant->getTranslation('name', 'en'))->toBe('Demo Restaurant Renamed')
        ->and($restaurant->currency_code)->toBe('SAR')
        ->and($restaurant->timezone)->toBe('Asia/Riyadh')
        ->and((float) $restaurant->tax_rate)->toBe(12.5)
        ->and((float) $restaurant->service_charge_rate)->toBe(7.0);
});
