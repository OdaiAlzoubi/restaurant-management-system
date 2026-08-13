<?php

use App\Domains\Menu\Models\MenuItem;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Policies\OrderPolicy;
use App\Domains\QrSession\Models\QrSession;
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

function rmsKitchenUser(string $role, ?int $branchId = null): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => Restaurant::first()->id,
        'branch_id' => $branchId,
    ]);
    $user->assignRole($role);

    return $user;
}

function rmsKitchenPlaceOrder(): Order
{
    $table = DiningTable::first();
    $cookie = test()->get(route('qr.scan', $table->qr_token))
        ->getCookie(QrSession::SESSION_COOKIE)
        ->getValue();

    $item = MenuItem::where('is_available', true)->first();

    test()->withCookie(QrSession::SESSION_COOKIE, $cookie)
        ->post(route('orders.store'), [
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
        ])->assertRedirect();

    return Order::first();
}

it('shows the kitchen board to kitchen staff with their restaurant orders', function () {
    rmsKitchenPlaceOrder();
    $user = rmsKitchenUser('kitchen_staff');

    $this->actingAs($user)
        ->get(route('kitchen.board'))
        ->assertOk()
        ->assertSee(Order::first()->order_number);

    $this->actingAs($user)
        ->get(route('kitchen.board.data'), ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonCount(1, 'queue')
        ->assertJsonPath('queue.0.order_number', Order::first()->order_number);
});

it('lets kitchen staff accept a pending order', function () {
    $order = rmsKitchenPlaceOrder();
    $user = rmsKitchenUser('kitchen_staff');

    $this->actingAs($user)
        ->post(route('kitchen.orders.accept', $order))
        ->assertRedirect();

    expect($order->refresh()->status)->toBe(OrderStatus::Accepted);
});

it('lets kitchen staff move an accepted order to preparing', function () {
    $order = rmsKitchenPlaceOrder();
    $user = rmsKitchenUser('kitchen_staff');

    $this->actingAs($user)->post(route('kitchen.orders.accept', $order))->assertRedirect();

    $this->actingAs($user)
        ->post(route('kitchen.orders.prepare', $order))
        ->assertRedirect();

    expect($order->refresh()->status)->toBe(OrderStatus::Preparing);
});

it('marks an order ready when all its items are ready', function () {
    $order = rmsKitchenPlaceOrder();
    $user = rmsKitchenUser('kitchen_staff');

    $this->actingAs($user)->post(route('kitchen.orders.accept', $order))->assertRedirect();
    $this->actingAs($user)->post(route('kitchen.orders.prepare', $order))->assertRedirect();

    foreach ($order->items as $item) {
        $this->actingAs($user)
            ->post(route('kitchen.items.ready', ['order' => $order, 'item' => $item]))
            ->assertRedirect();
    }

    expect($order->refresh()->status)->toBe(OrderStatus::Ready)
        ->and($order->items()->where('item_status', '!=', 'ready')->count())->toBe(0);
});

it('keeps the order active when only some items are ready', function () {
    $table = DiningTable::first();
    $cookie = test()->get(route('qr.scan', $table->qr_token))
        ->getCookie(QrSession::SESSION_COOKIE)
        ->getValue();

    $items = MenuItem::where('is_available', true)->get();

    test()->withCookie(QrSession::SESSION_COOKIE, $cookie)
        ->post(route('orders.store'), [
            'items' => $items->take(2)->map(fn ($item) => ['menu_item_id' => $item->id, 'quantity' => 1])->values()->all(),
        ])->assertRedirect();

    $order = Order::latest('id')->first();
    $user = rmsKitchenUser('kitchen_staff');
    $firstItem = $order->items->first();

    $this->actingAs($user)->post(route('kitchen.orders.accept', $order))->assertRedirect();
    $this->actingAs($user)->post(route('kitchen.orders.prepare', $order))->assertRedirect();

    $this->actingAs($user)
        ->post(route('kitchen.items.ready', ['order' => $order, 'item' => $firstItem]))
        ->assertRedirect();

    expect($order->refresh()->status)->toBe(OrderStatus::Preparing)
        ->and($firstItem->refresh()->item_status->value)->toBe('ready');
});

it('denies kitchen staff from marking served or completed via policy', function () {
    $order = rmsKitchenPlaceOrder();
    $user = rmsKitchenUser('kitchen_staff');

    $policy = new OrderPolicy;

    expect($policy->markServed($user, $order))->toBeFalse()
        ->and($policy->markCompleted($user, $order))->toBeFalse();
});

it('denies kitchen staff from transitioning orders of another branch', function () {
    $order = rmsKitchenPlaceOrder();

    $otherBranch = Branch::create([
        'restaurant_id' => Restaurant::first()->id,
        'name' => ['en' => 'Second Branch', 'ar' => 'فرع ثانٍ'],
        'code' => 'BRN-002',
        'is_active' => true,
    ]);

    $user = rmsKitchenUser('kitchen_staff', branchId: $otherBranch->id);

    $this->actingAs($user)
        ->post(route('kitchen.orders.accept', $order))
        ->assertForbidden();

    expect($order->refresh()->status)->toBe(OrderStatus::Pending);
});

it('denies the cashier from progressing kitchen states', function () {
    $order = rmsKitchenPlaceOrder();
    $user = rmsKitchenUser('cashier');

    $this->actingAs($user)
        ->post(route('kitchen.orders.accept', $order))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('kitchen.board'))
        ->assertOk();

    $this->actingAs($user)
        ->post(route('kitchen.items.ready', ['order' => $order, 'item' => $order->items->first()]))
        ->assertForbidden();
});

it('redirects guests away from the kitchen board', function () {
    $this->get(route('kitchen.board'))->assertRedirect(route('login'));
});
