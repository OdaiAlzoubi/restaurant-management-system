<?php

namespace App\Domains\Orders\DTOs;

use App\Domains\Orders\Enums\PlacedBy;
use App\Shared\DTOs\BaseDTO;

class PlaceOrderDTO extends BaseDTO
{
    /**
     * @param  array<int, OrderItemDTO>  $items
     */
    public function __construct(
        public readonly array $items,
        public readonly ?int $qrSessionId = null,
        public readonly PlacedBy $placedBy = PlacedBy::Customer,
        public readonly ?int $waiterId = null,
        public readonly ?string $notes = null,
    ) {
    }

    public function toArray(): array
    {
        return [
            'items' => array_map(fn (OrderItemDTO $item) => $item->toArray(), $this->items),
            'qr_session_id' => $this->qrSessionId,
            'placed_by' => $this->placedBy->value,
            'waiter_id' => $this->waiterId,
            'notes' => $this->notes,
        ];
    }

    public static function fromArray(array $data): static
    {
        return new static(
            items: array_map(
                fn (array $item) => OrderItemDTO::fromArray($item),
                $data['items'] ?? [],
            ),
            qrSessionId: isset($data['qr_session_id']) ? (int) $data['qr_session_id'] : null,
            placedBy: PlacedBy::tryFrom($data['placed_by'] ?? 'customer') ?? PlacedBy::Customer,
            waiterId: isset($data['waiter_id']) ? (int) $data['waiter_id'] : null,
            notes: $data['notes'] ?? null,
        );
    }
}