<?php

use App\Domains\Menu\Models\MenuItem;
use App\Domains\Orders\Actions\TransitionOrderStatusAction;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\QrSession\Models\QrSession;
use App\Domains\Restaurant\Models\DiningTable;
use Database\Seeders\DemoRestaurantSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(DemoRestaurantSeeder::class);
    $this->seed(MenuSeeder::class);
});

function rmsTableCookie(DiningTable $table): string
{
    return test()->get(route('qr.scan', $table->qr_token))
        ->getCookie(QrSession::SESSION_COOKIE)
        ->getValue();
}

function rmsValidItemPayload(MenuItem $item, int $quantity = 2): array
{
    return [
        'items' => [
            ['menu_item_id' => $item->id, 'quantity' => $quantity],
        ],
    ];
}

it('places a customer order from a valid QR session', function () {
    $table = DiningTable::first();
    $item = MenuItem::where('is_available', true)->first();
    $cookie = rmsTableCookie($table);
    $price = (float) $item->price;

    $response = $this->withCookie(QrSession::SESSION_COOKIE, $cookie)
        ->post(route('orders.store'), rmsValidItemPayload($item, 2));

    $response->assertRedirect();
    $this->assertDatabaseHas('orders', [
        'dining_table_id' => $table->id,
        'placed_by' => 'customer',
        'status' => 'pending',
    ]);

    $order = Order::first();

    expect($order)->not->toBeNull()
        ->and($order->order_number)->toStartWith('RMS-')
        ->and($order->qr_session_id)->toBe(QrSession::where('dining_table_id', $table->id)->latest('id')->value('id'))
        ->and($order->subtotal)->toBe(number_format($price * 2, 2, '.', ''));

    expect($order->items)->toHaveCount(1)
        ->and($order->items->first()->quantity)->toBe(2)
        ->and($order->items->first()->item_status->value)->toBe('pending');
});

it('computes tax and service charge on placed orders', function () {
    $table = DiningTable::first();
    $item = MenuItem::where('is_available', true)->first();
    $cookie = rmsTableCookie($table);
    $subtotal = (float) $item->price * 2;

    $this->withCookie(QrSession::SESSION_COOKIE, $cookie)
        ->post(route('orders.store'), rmsValidItemPayload($item, 2))
        ->assertRedirect();

    $order = Order::first();

    expect($order->tax_amount)->toBe(number_format($subtotal * 0.05, 2, '.', ''))
        ->and($order->service_charge_amount)->toBe(number_format($subtotal * 0.10, 2, '.', ''))
        ->and($order->total_amount)->toBe(number_format($subtotal * 1.15, 2, '.', ''));
});

it('includes add-ons in the line subtotal', function () {
    $table = DiningTable::first();
    $item = MenuItem::where('is_available', true)->first();
    $addon = $item->addons()->first();
    $cookie = rmsTableCookie($table);

    $this->withCookie(QrSession::SESSION_COOKIE, $cookie)
        ->post(route('orders.store'), [
            'items' => [
                [
                    'menu_item_id' => $item->id,
                    'quantity' => 1,
                    'addons' => [['id' => $addon->id, 'quantity' => 1]],
                ],
            ],
        ])
        ->assertRedirect();

    $order = Order::first();

    expect((float) $order->subtotal)->toBe(round((float) $item->price + (float) $addon->price, 2))
        ->and($order->items->first()->addons_snapshot[0]['id'])->toBe($addon->id);
});

it('rejects an order without a valid QR session', function () {
    $item = MenuItem::where('is_available', true)->first();

    $this->post(route('orders.store'), rmsValidItemPayload($item))
        ->assertRedirect(route('session.expired'));

    expect(Order::count())->toBe(0);
});

it('rejects an order for an unavailable item', function () {
    $table = DiningTable::first();
    $cookie = rmsTableCookie($table);
    $item = MenuItem::where('is_available', true)->first();
    $item->update(['is_available' => false]);

    $this->withCookie(QrSession::SESSION_COOKIE, $cookie)
        ->post(route('orders.store'), rmsValidItemPayload($item))
        ->assertSessionHasErrors('order');

    expect(Order::count())->toBe(0);
});

it('rejects invalid order payloads', function () {
    $table = DiningTable::first();
    $cookie = rmsTableCookie($table);

    $this->withCookie(QrSession::SESSION_COOKIE, $cookie)
        ->post(route('orders.store'), ['items' => []])
        ->assertSessionHasErrors('items');

    $this->withCookie(QrSession::SESSION_COOKIE, $cookie)
        ->post(route('orders.store'), ['items' => [['menu_item_id' => 999999, 'quantity' => 1]]])
        ->assertSessionHasErrors('items.0.menu_item_id');
});

it('shows the tracking page and polls status as json', function () {
    $table = DiningTable::first();
    $item = MenuItem::where('is_available', true)->first();
    $cookie = rmsTableCookie($table);

    $this->withCookie(QrSession::SESSION_COOKIE, $cookie)
        ->post(route('orders.store'), rmsValidItemPayload($item, 1))
        ->assertRedirect();

    $order = Order::first();

    $this->withCookie(QrSession::SESSION_COOKIE, $cookie)
        ->get(route('orders.track', $order))
        ->assertOk()
        ->assertSee($order->order_number)
        ->assertSee($order->status->label());

    $this->withCookie(QrSession::SESSION_COOKIE, $cookie)
        ->get(route('orders.status', $order), ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJson([
            'order_number' => $order->order_number,
            'status' => 'pending',
        ]);

    app(TransitionOrderStatusAction::class)->transition($order, OrderStatus::Accepted);
    app(TransitionOrderStatusAction::class)->transition($order, OrderStatus::Preparing);

    $this->withCookie(QrSession::SESSION_COOKIE, $cookie)
        ->get(route('orders.status', $order), ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJson(['status' => 'preparing']);
});

it('hides orders of other tables from tracking', function () {
    [$tableA, $tableB] = DiningTable::orderBy('id')->take(2)->get();
    $item = MenuItem::where('is_available', true)->first();

    $cookieA = rmsTableCookie($tableA);

    $this->withCookie(QrSession::SESSION_COOKIE, $cookieA)
        ->post(route('orders.store'), rmsValidItemPayload($item, 1))
        ->assertRedirect();

    $order = Order::first();

    $cookieB = rmsTableCookie($tableB);

    $this->withCookie(QrSession::SESSION_COOKIE, $cookieB)
        ->get(route('orders.track', $order))
        ->assertNotFound();

    $this->withCookie(QrSession::SESSION_COOKIE, $cookieB)
        ->get(route('orders.status', $order), ['Accept' => 'application/json'])
        ->assertNotFound();
});
