<?php

use App\Domains\Menu\Models\MenuItem;
use App\Domains\Orders\Actions\AcceptOrderAction;
use App\Domains\Orders\Actions\AddItemsToOrderAction;
use App\Domains\Orders\Actions\CancelOrderAction;
use App\Domains\Orders\Actions\MarkItemReadyAction;
use App\Domains\Orders\Actions\MarkOrderPreparingAction;
use App\Domains\Orders\Actions\ServeOrderAction;
use App\Domains\Orders\DTOs\OrderItemDTO;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Payment\Enums\PaymentMethod;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\Payment;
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

function rmsCashierUser(string $role, ?int $branchId = null): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => Restaurant::first()->id,
        'branch_id' => $branchId,
    ]);
    $user->assignRole($role);

    return $user;
}

function rmsServedOrder(): Order
{
    $table = DiningTable::first();
    $item = MenuItem::where('is_available', true)->first();

    $order = app(AddItemsToOrderAction::class)->place(
        $table,
        [OrderItemDTO::fromArray(['menu_item_id' => $item->id, 'quantity' => 2])],
    );

    app(AcceptOrderAction::class)->accept($order);
    app(MarkOrderPreparingAction::class)->markPreparing($order);

    foreach ($order->items as $line) {
        app(MarkItemReadyAction::class)->markReady($line);
    }

    app(ServeOrderAction::class)->serve($order->refresh());

    return $order->refresh();
}

it('lists served orders on the cashier payment index', function () {
    rmsServedOrder();
    $user = rmsCashierUser('cashier');

    $this->actingAs($user)
        ->get(route('cashier.payment.index'))
        ->assertOk()
        ->assertSee(Order::first()->order_number);
});

it('records a cash payment, completes the order, closes the session and frees the table', function () {
    $table = DiningTable::first();
    $item = MenuItem::where('is_available', true)->first();

    $cookie = test()->get(route('qr.scan', $table->qr_token))
        ->getCookie(QrSession::SESSION_COOKIE)
        ->getValue();

    test()->withCookie(QrSession::SESSION_COOKIE, $cookie)
        ->post(route('orders.store'), [
            'items' => [['menu_item_id' => $item->id, 'quantity' => 2]],
        ])->assertRedirect();

    $order = Order::first();
    app(AcceptOrderAction::class)->accept($order);
    app(MarkOrderPreparingAction::class)->markPreparing($order);

    foreach ($order->items as $line) {
        app(MarkItemReadyAction::class)->markReady($line);
    }

    app(ServeOrderAction::class)->serve($order->refresh());

    $user = rmsCashierUser('cashier');

    $this->actingAs($user)
        ->post(route('cashier.orders.pay', $order), ['method' => PaymentMethod::Cash->value])
        ->assertRedirect(route('cashier.invoice.show', $order));

    $payment = Payment::first();

    expect($payment)->not->toBeNull()
        ->and($payment->order_id)->toBe($order->id)
        ->and($payment->method)->toBe(PaymentMethod::Cash)
        ->and($payment->status)->toBe(PaymentStatus::Completed)
        ->and($payment->amount)->toBe($order->total_amount)
        ->and($payment->reference)->toStartWith('CASH-')
        ->and($order->refresh()->status)->toBe(OrderStatus::Completed);

    $session = QrSession::where('dining_table_id', $order->dining_table_id)->first();

    expect($session)->not->toBeNull()
        ->and($session->status)->toBe(QrSession::STATUS_CLOSED)
        ->and($table->refresh()->status)->toBe('available');
});

it('prevents double payment for the same order', function () {
    $order = rmsServedOrder();
    $user = rmsCashierUser('cashier');

    $this->actingAs($user)
        ->post(route('cashier.orders.pay', $order), ['method' => PaymentMethod::Cash->value])
        ->assertRedirect(route('cashier.invoice.show', $order));

    $this->actingAs($user)
        ->post(route('cashier.orders.pay', $order), ['method' => PaymentMethod::Card->value])
        ->assertSessionHasErrors('payment');

    expect(Payment::where('order_id', $order->id)->count())->toBe(1);
});

it('rejects paying for a cancelled order', function () {
    $table = DiningTable::first();
    $item = MenuItem::where('is_available', true)->first();

    $order = app(AddItemsToOrderAction::class)->place(
        $table,
        [OrderItemDTO::fromArray(['menu_item_id' => $item->id, 'quantity' => 1])],
    );

    app(CancelOrderAction::class)->cancel($order);

    $user = rmsCashierUser('cashier');

    $this->actingAs($user)
        ->post(route('cashier.orders.pay', $order), ['method' => PaymentMethod::Cash->value])
        ->assertSessionHasErrors('payment');

    expect(Payment::count())->toBe(0);
});

it('shows the printable invoice after a completed payment', function () {
    $order = rmsServedOrder();
    $user = rmsCashierUser('cashier');

    $this->actingAs($user)
        ->post(route('cashier.orders.pay', $order), ['method' => PaymentMethod::Card->value])
        ->assertRedirect(route('cashier.invoice.show', $order));

    $payment = Payment::first();

    $this->actingAs($user)
        ->get(route('cashier.invoice.show', $order))
        ->assertOk()
        ->assertSee($order->order_number)
        ->assertSee($payment->reference);
});

it('denies cashier access to an order of another branch', function () {
    $order = rmsServedOrder();

    $otherBranch = Branch::create([
        'restaurant_id' => Restaurant::first()->id,
        'name' => ['en' => 'Second Branch', 'ar' => 'فرع ثانٍ'],
        'code' => 'BRN-002',
        'is_active' => true,
    ]);

    $user = rmsCashierUser('cashier', branchId: $otherBranch->id);

    $this->actingAs($user)
        ->post(route('cashier.orders.pay', $order), ['method' => PaymentMethod::Cash->value])
        ->assertForbidden();

    expect(Payment::count())->toBe(0);
});

it('denies non-cashier roles from the payment screens', function () {
    $order = rmsServedOrder();

    $kitchen = rmsCashierUser('kitchen_staff');

    $this->actingAs($kitchen)
        ->get(route('cashier.payment.index'))
        ->assertForbidden();

    $this->actingAs($kitchen)
        ->post(route('cashier.orders.pay', $order), ['method' => PaymentMethod::Cash->value])
        ->assertForbidden();
});

it('redirects guests away from the cashier screens', function () {
    $this->get(route('cashier.payment.index'))->assertRedirect(route('login'));
});
