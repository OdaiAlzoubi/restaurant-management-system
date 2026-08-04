<?php

namespace App\Domains\Orders\Actions;

use App\Domains\Menu\Models\MenuItem;
use App\Domains\Orders\DTOs\OrderItemDTO;
use App\Domains\Orders\DTOs\PlaceOrderDTO;
use App\Domains\Orders\Events\OrderPlaced;
use App\Domains\Orders\Exceptions\CannotPlaceOrderException;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Repositories\OrderRepositoryInterface;
use App\Domains\Orders\Services\OrderPricingService;
use App\Domains\QrSession\Models\QrSession;
use App\Domains\Restaurant\Models\DiningTable;
use App\Shared\Helpers\OrderNumberGenerator;
use Illuminate\Database\DatabaseManager;
use InvalidArgumentException;

class PlaceOrderAction
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private OrderPricingService $pricing,
        private DatabaseManager $db,
    ) {
    }

    public function place(DiningTable $table, PlaceOrderDTO $dto): Order
    {
        if ($dto->items === []) {
            throw new InvalidArgumentException('An order must contain at least one item.');
        }

        if ($dto->qrSessionId !== null) {
            $session = QrSession::find($dto->qrSessionId);

            if ($session === null || ! $session->isActive()) {
                throw new CannotPlaceOrderException('Your dining session is not active anymore.');
            }

            if ($session->dining_table_id !== $table->id) {
                throw new CannotPlaceOrderException('Session does not match the table.');
            }
        }

        $lines = [];
        $lineData = [];

        foreach ($dto->items as $itemDTO) {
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
        $totals = $this->pricing->calculate(
            $lineData,
            (float) ($restaurant?->tax_rate ?? config('rms.default_tax_rate')),
            (float) ($restaurant?->service_charge_rate ?? config('rms.default_service_charge_rate')),
        );

        return $this->db->transaction(function () use ($table, $dto, $lines, $totals) {
            $order = $this->orders->createOrder([
                'restaurant_id' => $table->restaurant_id,
                'branch_id' => $table->branch_id,
                'dining_table_id' => $table->id,
                'qr_session_id' => $dto->qrSessionId,
                'order_number' => OrderNumberGenerator::generate(
                    config('rms.order_number_prefix', 'RMS'),
                    fn (string $candidate) => $this->orders->findByNumber($candidate) !== null,
                ),
                'status' => 'pending',
                'placed_by' => $dto->placedBy->value,
                'waiter_id' => $dto->waiterId,
                'subtotal' => $totals['subtotal'],
                'tax_amount' => $totals['tax_amount'],
                'service_charge_amount' => $totals['service_charge_amount'],
                'discount_amount' => $totals['discount_amount'],
                'total_amount' => $totals['total_amount'],
                'notes' => $dto->notes,
            ]);

            $this->orders->createItems($order, $lines);

            OrderPlaced::dispatch($order, $dto->placedBy->value);

            return $order;
        });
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