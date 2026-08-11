<?php

namespace App\Domains\Orders\Support;

use App\Domains\Orders\Enums\OrderStatus;
use App\Shared\Support\AbstractStateMachine;

class OrderStateMachine extends AbstractStateMachine
{
    protected array $allowedTransitions = [
        'pending' => ['accepted', 'cancelled'],
        'accepted' => ['preparing', 'cancelled'],
        'preparing' => ['ready'],
        'ready' => ['served'],
        'served' => ['completed'],
        'completed' => [],
        'cancelled' => [],
    ];

    public function canTransition(OrderStatus $from, OrderStatus $to): bool
    {
        return $this->can($from->value, $to->value);
    }

    protected function apply(string $from, string $to): void
    {
        // Persistence and history recording live in the actions/listeners.
    }
}
