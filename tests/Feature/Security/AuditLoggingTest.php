<?php

use App\Domains\Auth\Actions\AssignRoleAction;
use App\Domains\Menu\Models\MenuItem;
use App\Domains\Orders\Actions\AcceptOrderAction;
use App\Domains\Orders\Actions\AddItemsToOrderAction;
use App\Domains\Orders\Actions\MarkItemReadyAction;
use App\Domains\Orders\Actions\MarkOrderPreparingAction;
use App\Domains\Orders\Actions\ServeOrderAction;
use App\Domains\Orders\DTOs\OrderItemDTO;
use App\Domains\Orders\Models\Order;
use App\Domains\Payment\Actions\RecordPaymentAction;
use App\Domains\Payment\DTOs\PaymentDTO;
use App\Domains\Payment\Enums\PaymentMethod;
use App\Domains\Payment\Models\Payment;
use App\Domains\Reporting\Models\AuditLog;
use App\Domains\Restaurant\Actions\RegenerateTableQrAction;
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

function rmsAuditActor(string $role): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => Restaurant::first()->id,
        'branch_id' => Branch::first()->id,
    ]);
    $user->assignRole($role);

    return $user;
}

function rmsAuditOrder(): Order
{
    $table = DiningTable::first();
    $item = MenuItem::where('is_available', true)->first();

    return app(AddItemsToOrderAction::class)->place(
        $table,
        [OrderItemDTO::fromArray(['menu_item_id' => $item->id, 'quantity' => 1])],
    );
}

it('audits order status changes', function () {
    $order = rmsAuditOrder();
    app(AcceptOrderAction::class)->accept($order);

    $log = AuditLog::where('action', 'order.status_changed')->first();

    expect($log)->not->toBeNull()
        ->and($log->auditable_type)->toBe(Order::class)
        ->and($log->old_values['status'])->toBe('pending')
        ->and($log->new_values['status'])->toBe('accepted');
});

it('audits completed payments', function () {
    $table = DiningTable::first();
    $item = MenuItem::where('is_available', true)->first();

    $order = app(AddItemsToOrderAction::class)->place(
        $table,
        [OrderItemDTO::fromArray(['menu_item_id' => $item->id, 'quantity' => 2])],
    );

    app(AcceptOrderAction::class)->accept($order);
    app(MarkOrderPreparingAction::class)->markPreparing($order->refresh());

    foreach ($order->refresh()->items as $line) {
        app(MarkItemReadyAction::class)->markReady($line);
    }

    app(ServeOrderAction::class)->serve($order->refresh());

    app(RecordPaymentAction::class)->record(new PaymentDTO(
        order: $order->refresh(),
        method: PaymentMethod::Cash,
    ));

    $log = AuditLog::where('action', 'payment.completed')->first();

    expect($log)->not->toBeNull()
        ->and($log->auditable_type)->toBe(Payment::class)
        ->and($log->new_values['method'])->toBe('cash')
        ->and($log->new_values['order_id'])->toBe($order->id);
});

it('audits qr regeneration', function () {
    $table = DiningTable::first();

    app(RegenerateTableQrAction::class)->regenerate($table);

    $log = AuditLog::where('action', 'table.qr_regenerated')->first();

    expect($log)->not->toBeNull()
        ->and($log->auditable_type)->toBe(DiningTable::class)
        ->and($log->auditable_id)->toBe($table->id);
});

it('audits role assignment', function () {
    $admin = rmsAuditActor('admin');
    $target = rmsAuditActor('waiter');

    app(AssignRoleAction::class)->assign($target, 'manager', $admin);

    $log = AuditLog::where('action', 'user.role_assigned')->first();

    expect($log)->not->toBeNull()
        ->and($log->new_values['role'])->toBe('manager');
});
