<?php

namespace App\Domains\Orders\Actions;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Events\OrderStatusChanged;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Repositories\OrderRepositoryInterface;
use App\Domains\Orders\Support\OrderStateMachine;
use App\Shared\Exceptions\InvalidStateTransitionException;
use App\Shared\Models\User;
use Illuminate\Database\DatabaseManager;

class TransitionOrderStatusAction
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private OrderStateMachine $stateMachine,
        private DatabaseManager $db,
    ) {
    }

    public function transition(Order $order, OrderStatus $to, ?User $actor = null, bool $force = false): Order
    {
        return $this->db->transaction(function () use ($order, $to, $actor, $force) {
            $locked = $this->orders->find($order->getKey());

            if ($locked === null) {
                throw new \RuntimeException('Order no longer exists.');
            }

            $from = $locked->status;

            if (! $force) {
                $this->stateMachine->transition($from->value, $to->value);
            }

            $updated = $this->orders->updateStatus($locked, $to);

            OrderStatusChanged::dispatch($updated, $from, $to, $actor);

            return $updated;
        });
    }

    /**
     * Cancellation is only legal from pending/accepted. Use forceCancel()
     * (separate, permission-gated action) for later states.
     */
    public function cancel(Order $order, ?User $actor = null, ?string $note = null): Order
    {
        if (! $this->stateMachine->can($order->status->value, OrderStatus::Cancelled->value)) {
            throw new InvalidStateTransitionException(
                'An order can only be cancelled before food preparation starts.'
            );
        }

        return $this->transition($order, OrderStatus::Cancelled, $actor);
    }
}