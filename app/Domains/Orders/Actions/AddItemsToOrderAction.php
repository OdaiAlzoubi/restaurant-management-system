<?php

namespace App\Domains\Orders\Actions;

use App\Domains\Menu\Models\MenuItem;
use App\Domains\Orders\DTOs\OrderItemDTO;
use App\Domains\Orders\Enums\PlacedBy;
use App\Domains\Orders\Events\OrderPlaced;
use App\Domains\Orders\Exceptions\CannotPlaceOrderException;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Repositories\OrderRepositoryInterface;
use App\Domains\Orders\Services\OrderPricingService;
use App\Domains\Restaurant\Models\DiningTable;
use App\Shared\Helpers\OrderNumberGenerator;
use App\Shared\Models\User;
use Illuminate\Database\DatabaseManager;

class AddItemsToOrderAction
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private OrderPricingService $pricing,
        private DatabaseManager $db,
    ) {
    }

    /**
     * Waiter/staff path: place or extend an order for a table without a QR session.
     * Appends to the table's latest active order, or creates a new one.
     *
     * @param  array<int, OrderItemDTO>  $items
     */
    public function place(DiningTable $table, array $items, ?User $actor = null, ?string $notes = null): Order
    {
        if ($items === []) {
            throw new \InvalidArgumentException('An order must contain at least one item.');
        }

        $lines = [];
        $lineData = [];

        foreach ($items as $itemDTO) {
            $item = MenuItem::query()
                ->where('id', $itemDTO->menuItemId)
                ->where('restaurant_id', $table->restaurant_id)
                ->where('is_available', true)
                ->first();

            if ($item === null) {
                throw new CannotPlaceOrderException(
                    sprintf('Menu item %d is not available anymore.', $itemDTO->menuItemId)
                );
            }

            [$lineSubtotal, $addonsSnapshot] = $this->snapshotLine($item, $itemDTO);

            $lines[] = [
                'menu_item_id' => $item->id,
                'item_name_snapshot' => $item->getTranslations('name'),
                'unit_price' => $item->price,
                'quantity' => $itemDTO->quantity,
                'addons_snapshot' => $addonsSnapshot,
                'line_subtotal' => $lineSubtotal,
                'notes' => $itemDTO->notes,
            ];

            $lineData[] = [
                'unit_price' => (float) $item->price,
                'quantity' => $itemDTO->quantity,
                'addons_total' => $lineSubtotal - ((float) $item->price * $itemDTO->quantity),
            ];
        }

        $restaurant = $table->restaurant()->first();

        return $this->db->transaction(function () use ($table, $lines, $lineData, $restaurant, $actor, $notes) {
            $existing = $this->orders->latestActiveForTable($table->id);

            if ($existing !== null) {
                $this->orders->addItems($existing, $lines);
                $this->orders->updateTotals($existing, $this->totalsFor($existing, $lineData, $restaurant));

                return $existing;
            }

            $order = $this->orders->createOrder([
                'restaurant_id' => $table->restaurant_id,
                'branch_id' => $table->branch_id,
                'dining_table_id' => $table->id,
                'qr_session_id' => null,
                'order_number' => OrderNumberGenerator::generate(
                    config('rms.order_number_prefix', 'RMS'),
                    fn (string $candidate) => $this->orders->findByNumber($candidate) !== null,
                ),
                'status' => 'pending',
                'placed_by' => PlacedBy::Waiter->value,
                'waiter_id' => $actor?->id,
                'subtotal' => 0,
                'tax_amount' => 0,
                'service_charge_amount' => 0,
                'discount_amount' => 0,
                'total_amount' => 0,
                'notes' => $notes,
            ]);

            $table->forceFill(['status' => 'occupied'])->save();

            $this->orders->createItems($order, $lines);
            $this->orders->updateTotals($order, $this->totalsFor($order, $lineData, $restaurant));

            OrderPlaced::dispatch($order, PlacedBy::Waiter->value);

            return $order;
        });
    }

    /**
     * @param  array<int, array{unit_price: float, quantity: int, addons_total: float}>  $newLineData
     */
    private function totalsFor(Order $order, array $newLineData, $restaurant): array
    {
        $lineData = $order->items->map(fn ($item) => [
            'unit_price' => (float) $item->unit_price,
            'quantity' => (int) $item->quantity,
            'addons_total' => (float) $item->line_subtotal - ((float) $item->unit_price * (int) $item->quantity),
        ])->all();

        return $this->pricing->calculate(
            array_merge($lineData, $newLineData),
            (float) ($restaurant?->tax_rate ?? config('rms.default_tax_rate')),
            (float) ($restaurant?->service_charge_rate ?? config('rms.default_service_charge_rate')),
        );
    }

    /**
     * @return array{0: float, 1: array|null}
     */
    private function snapshotLine(MenuItem $item, OrderItemDTO $dto): array
    {
        $base = (float) $item->price * $dto->quantity;
        $addonsTotal = 0.0;
        $snapshot = null;

        if (is_array($dto->addons) && $dto->addons !== []) {
            $snapshot = [];

            foreach ($dto->addons as $addon) {
                $addonModel = $item->addons()->find($addon['id'] ?? null);

                if ($addonModel === null) {
                    throw new CannotPlaceOrderException('A selected add-on is no longer available.');
                }

                $price = (float) $addonModel->price;
                $quantity = max(1, (int) ($addon['quantity'] ?? 1));

                $addonsTotal += $price * $quantity;
                $snapshot[] = [
                    'id' => $addonModel->id,
                    'name' => $addonModel->getTranslations('name'),
                    'price' => $price,
                    'quantity' => $quantity,
                ];
            }
        }

        return [round($base + $addonsTotal, 2), $snapshot];
    }
}