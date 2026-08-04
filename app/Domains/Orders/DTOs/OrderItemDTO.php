<?php

namespace App\Domains\Orders\DTOs;

use App\Shared\DTOs\BaseDTO;

class OrderItemDTO extends BaseDTO
{
    public function __construct(
        public readonly int $menuItemId,
        public readonly int $quantity,
        public readonly ?array $addons = null,
        public readonly ?string $notes = null,
    ) {
    }

    public function toArray(): array
    {
        return [
            'menu_item_id' => $this->menuItemId,
            'quantity' => $this->quantity,
            'addons' => $this->addons,
            'notes' => $this->notes,
        ];
    }

    public static function fromArray(array $data): static
    {
        return new static(
            menuItemId: (int) $data['menu_item_id'],
            quantity: max(1, (int) ($data['quantity'] ?? 1)),
            addons: isset($data['addons']) ? (array) $data['addons'] : null,
            notes: $data['notes'] ?? null,
        );
    }
}