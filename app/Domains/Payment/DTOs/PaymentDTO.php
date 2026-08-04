<?php

namespace App\Domains\Payment\DTOs;

use App\Domains\Orders\Models\Order;
use App\Domains\Payment\Enums\PaymentMethod;
use App\Shared\DTOs\BaseDTO;

class PaymentDTO extends BaseDTO
{
    public function __construct(
        public readonly Order $order,
        public readonly PaymentMethod $method,
        public readonly ?int $cashierId = null,
        public readonly ?string $note = null,
    ) {
    }

    public function toArray(): array
    {
        return [
            'order_id' => $this->order->id,
            'method' => $this->method->value,
            'cashier_id' => $this->cashierId,
            'note' => $this->note,
        ];
    }

    public static function fromArray(array $data): static
    {
        throw new \LogicException('PaymentDTO is resolved from an Order at runtime.');
    }
}