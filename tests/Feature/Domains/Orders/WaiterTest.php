<?php

use App\Domains\Menu\Models\MenuItem;
use App\Domains\Orders\Actions\AcceptOrderAction;
use App\Domains\Orders\Actions\AddItemsToOrderAction;
use App\Domains\Orders\Actions\MarkItemReadyAction;
use App\Domains\Orders\Actions\MarkOrderPreparingAction;
use App\Domains\Orders\DTOs\OrderItemDTO;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Enums\PlacedBy;
use App\Domains\Orders\Models\Order;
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

function rmsWaiterUser(string $role, ?int $branchId = null, ?int $restaurantId = null): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => $restaurantId ?? Restaurant::first()->id,
        'branch_id' => $branchId,
    ]);
    $user->assignRole($role);

    return $user;
}

function rmsWaiterStaffOrder(DiningTable $table, array $items, ?User $actor = null): Order
{
    return app(AddItemsToOrderAction::class)->place(
        $table,
        array_map(fn (array $item) => OrderItemDTO::fromArray($item), $items),
        $actor,
        null,
    );
}

it('shows the waiter dashboard with tables for the branch', function () {
    $user = rmsWaiterUser('waiter');

    $this->actingAs($user)
        ->get(route('waiter.dashboard'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('waiter.tables.data'), ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonCount(8, 'tables')
        ->assertJsonPath('tables.0.status', 'available');
});

it('lets a waiter place a staff order on a table without a QR session', function () {
    $table = DiningTable::first();
    $user = rmsWaiterUser('waiter');

    $this->actingAs($user)
        ->post(route('waiter.tables.orders.store', $table), [
            'items' => [['menu_item_id' => MenuItem::where('is_available', true)->first()->id, 'quantity' => 2]],
        ])
        ->assertRedirect();

    $order = Order::first();

    expect($order)->not->toBeNull()
        ->and($order->placed_by)->toBe(PlacedBy::Waiter->value)
        ->and($order->waiter_id)->toBe($user->id)
        ->and($order->qr_session_id)->toBeNull()
        ->and($order->dining_table_id)->toBe($table->id)
        ->and($table->refresh()->status)->toBe('occupied');
});

it('appends items to the latest active order for the same table', function () {
    $table = DiningTable::first();
    $user = rmsWaiterUser('waiter');
    $items = MenuItem::where('is_available', true)->take(2)->get();

    $first = rmsWaiterStaffOrder($table, [['menu_item_id' => $items[0]->id, 'quantity' => 1]], $user);
    $this->actingAs($user)
        ->post(route('waiter.tables.orders.store', $table), [
            'items' => [['menu_item_id' => $items[1]->id, 'quantity' => 1]],
        ])
        ->assertRedirect();

    expect($first->refresh()->items)->toHaveCount(2)
        ->and(Order::where('dining_table_id', $table->id)->count())->toBe(1);
});

it('recomputes totals when items are appended', function () {
    $table = DiningTable::first();
    $user = rmsWaiterUser('waiter');
    $items = MenuItem::where('is_available', true)->take(2)->get();

    $order = rmsWaiterStaffOrder($table, [['menu_item_id' => $items[0]->id, 'quantity' => 1]], $user);
    $before = (float) $order->total_amount;

    $this->actingAs($user)->post(route('waiter.tables.orders.store', $table), [
        'items' => [['menu_item_id' => $items[1]->id, 'quantity' => 1]],
    ])->assertRedirect();

    $after = (float) $order->refresh()->total_amount;

    expect($after)->toBeGreaterThan($before);
});

it('lets a waiter serve a ready order (end-to-end kitchen flow)', function () {
    $table = DiningTable::first();
    $user = rmsWaiterUser('waiter');
    $order = rmsWaiterStaffOrder($table, [['menu_item_id' => MenuItem::where('is_available', true)->first()->id, 'quantity' => 1]], $user);

    app(AcceptOrderAction::class)->accept($order);
    app(MarkOrderPreparingAction::class)->markPreparing($order);

    foreach ($order->items as $item) {
        app(MarkItemReadyAction::class)->markReady($item);
    }

    expect($order->refresh()->status)->toBe(OrderStatus::Ready);

    $this->actingAs($user)
        ->post(route('waiter.orders.serve', $order))
        ->assertRedirect();

    expect($order->refresh()->status)->toBe(OrderStatus::Served);
});

it('denies serving the order to kitchen staff', function () {
    $table = DiningTable::first();
    $order = rmsWaiterStaffOrder($table, [['menu_item_id' => MenuItem::where('is_available', true)->first()->id, 'quantity' => 1]]);

    app(AcceptOrderAction::class)->accept($order);
    app(MarkOrderPreparingAction::class)->markPreparing($order);

    foreach ($order->items as $item) {
        app(MarkItemReadyAction::class)->markReady($item);
    }

    $kitchen = rmsWaiterUser('kitchen_staff');

    $this->actingAs($kitchen)
        ->post(route('waiter.orders.serve', $order))
        ->assertForbidden();
});

it('denies serving an order from another branch', function () {
    $table = DiningTable::first();
    $order = rmsWaiterStaffOrder($table, [['menu_item_id' => MenuItem::where('is_available', true)->first()->id, 'quantity' => 1]]);

    app(AcceptOrderAction::class)->accept($order);
    app(MarkOrderPreparingAction::class)->markPreparing($order);

    foreach ($order->items as $item) {
        app(MarkItemReadyAction::class)->markReady($item);
    }

    $otherBranch = Branch::create([
        'restaurant_id' => Restaurant::first()->id,
        'name' => ['en' => 'Second Branch', 'ar' => 'فرع ثانٍ'],
        'code' => 'BRN-002',
        'is_active' => true,
    ]);

    $waiter = rmsWaiterUser('waiter', branchId: $otherBranch->id);

    $this->actingAs($waiter)
        ->post(route('waiter.orders.serve', $order))
        ->assertForbidden();
});

it('redirects guests away from the waiter dashboard', function () {
    $this->get(route('waiter.dashboard'))->assertRedirect(route('login'));
});
