<?php

use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;
use Database\Seeders\DemoRestaurantSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('public');
    $this->seed(DemoRestaurantSeeder::class);
});

function rmsRestaurantUser(string $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

it('lets super_admin create a branch with a translatable name', function () {
    $this->actingAs(rmsRestaurantUser('super_admin'));

    $this->post(route('admin.branches.store'), [
        'name' => ['en' => 'Uptown', 'ar' => 'أبتاون'],
        'address' => '2 Uptown Ave',
        'phone' => '+1 555-0200',
        'timezone' => 'UTC',
        'is_active' => true,
    ])->assertRedirect(route('admin.branches.index'));

    $branch = Branch::where('restaurant_id', Restaurant::first()->id)
        ->where('name->en', 'Uptown')
        ->first();

    expect($branch)->not->toBeNull()
        ->and($branch->getTranslation('name', 'en'))->toBe('Uptown')
        ->and($branch->getTranslation('name', 'ar'))->toBe('أبتاون');
});

it('lets admin create a table with a qr token and generated image', function () {
    $admin = rmsRestaurantUser('admin');
    $branch = Branch::first();

    $this->actingAs($admin)
        ->post(route('admin.tables.store', $branch), [
            'table_number' => '10',
            'seats_count' => 4,
        ])
        ->assertRedirect(route('admin.tables.index', $branch));

    $table = DiningTable::where('branch_id', $branch->id)
        ->where('table_number', '10')
        ->first();

    expect($table)->not->toBeNull()
        ->and(strlen($table->qr_token))->toBe(48)
        ->and($table->qr_image_path)->not->toBeNull()
        ->and(Storage::disk('public')->exists($table->qr_image_path))->toBeTrue();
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

    $this->post(route('admin.branches.store'), [
        'name' => ['en' => 'Second Branch', 'ar' => 'فرع ثانٍ'],
        'address' => '9 Second St',
    ])->assertRedirect(route('admin.branches.index'));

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

it('streams the table QR code as a png image', function () {
    $admin = rmsRestaurantUser('admin');
    $table = DiningTable::first();

    $response = $this->actingAs($admin)->get(route('admin.tables.qr', $table));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('image/png');
});

it('regenerates the QR token and image for a table', function () {
    $admin = rmsRestaurantUser('admin');
    $table = DiningTable::first();
    $oldToken = $table->qr_token;
    $oldPath = $table->qr_image_path;

    $this->actingAs($admin)
        ->post(route('admin.tables.regenerate-qr', $table))
        ->assertRedirect(route('admin.tables.index', $table->branch_id));

    $table->refresh();

    expect($table->qr_token)->not->toBe($oldToken)
        ->and($table->qr_image_path)->not->toBe($oldPath)
        ->and(strlen($table->qr_token))->toBe(48)
        ->and(Storage::disk('public')->exists($table->qr_image_path))->toBeTrue()
        ->and(Storage::disk('public')->missing($oldPath))->toBeTrue();
});

it('blocks waiter from the branches area', function () {
    $waiter = rmsRestaurantUser('waiter');

    $this->actingAs($waiter)->get(route('admin.branches.index'))->assertForbidden();
});

it('lets manager create tables but not branches', function () {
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
        ->post(route('admin.branches.store'), [
            'name' => ['en' => 'Nope', 'ar' => 'لا'],
        ])
        ->assertForbidden();

    expect(Branch::where('name->en', 'Nope')->exists())->toBeFalse();
});

it('only lets admin or super_admin regenerate a table QR code', function () {
    $manager = rmsRestaurantUser('manager');
    $table = DiningTable::first();

    $this->actingAs($manager)
        ->post(route('admin.tables.regenerate-qr', $table))
        ->assertForbidden();
});

it('deactivates a table', function () {
    $admin = rmsRestaurantUser('admin');
    $table = DiningTable::first();

    $this->actingAs($admin)
        ->post(route('admin.tables.deactivate', $table))
        ->assertRedirect(route('admin.tables.index', $table->branch_id));

    expect($table->refresh()->status)->toBe('inactive')
        ->and($table->branch()->first())->not->toBeNull();
});
