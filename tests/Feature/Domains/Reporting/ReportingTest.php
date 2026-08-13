<?php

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
use App\Domains\Reporting\Jobs\GenerateDailySalesSummaryJob;
use App\Domains\Reporting\Models\DailySalesSummary;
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

function rmsReportUser(string $role, ?int $branchId = null): User
{
    $user = User::factory()->create([
        'is_active' => true,
        'restaurant_id' => Restaurant::first()->id,
        'branch_id' => $branchId,
    ]);
    $user->assignRole($role);

    return $user;
}

function rmsCompletedOrder(): Order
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

    app(RecordPaymentAction::class)->record(new PaymentDTO(
        order: $order,
        method: PaymentMethod::Cash,
    ));

    return $order->refresh();
}

it('shows today metrics on the dashboard to a manager', function () {
    $order = rmsCompletedOrder();
    $user = rmsReportUser('manager');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('1')
        ->assertSee(number_format((float) $order->total_amount, 2));
});

it('lists completed order sales for the selected range', function () {
    $order = rmsCompletedOrder();
    $user = rmsReportUser('manager');

    $this->actingAs($user)
        ->get(route('reports.dashboard', ['from' => now()->toDateString(), 'to' => now()->toDateString()]))
        ->assertOk()
        ->assertSee(now()->toDateString())
        ->assertSee(number_format((float) $order->total_amount, 2));
});

it('exports the sales report as csv', function () {
    $order = rmsCompletedOrder();
    $user = rmsReportUser('manager');

    $response = $this->actingAs($user)
        ->get(route('reports.sales.export', ['from' => now()->toDateString(), 'to' => now()->toDateString()]));

    $response->assertOk();
    $response->assertHeader('Content-Type');
    expect($response->headers->get('Content-Type'))->toContain('text/csv')
        ->and($response->headers->get('Content-Disposition'))->toContain('sales-report-');

    ob_start();
    $response->baseResponse->sendContent();
    $content = ob_get_clean();

    expect((string) $content)->toContain('Gross revenue')
        ->toContain('Service charge')
        ->toContain(now()->toDateString());
});

it('generates daily summaries that reconcile with raw completed orders', function () {
    $order = rmsCompletedOrder();

    (new GenerateDailySalesSummaryJob(now()))->handle();

    $summary = DailySalesSummary::first();

    expect($summary)->not->toBeNull()
        ->and($summary->restaurant_id)->toBe(Restaurant::first()->id)
        ->and($summary->branch_id)->toBe(Branch::first()->id)
        ->and($summary->order_count)->toBe(1)
        ->and($summary->net_revenue)->toBe($order->total_amount);
});

it('denies non-report roles from the dashboard and reports', function () {
    rmsCompletedOrder();
    $user = rmsReportUser('waiter');

    $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
    $this->actingAs($user)->get(route('reports.dashboard'))->assertForbidden();
});

it('redirects guests away from the dashboard', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});
