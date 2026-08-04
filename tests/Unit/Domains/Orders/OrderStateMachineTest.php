<?php

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Support\OrderStateMachine;
use App\Shared\Exceptions\InvalidStateTransitionException;

function stateMachine(): OrderStateMachine
{
    return new OrderStateMachine();
}

it('allows the happy path from pending to completed', function () {
    $machine = stateMachine();

    $states = [
        OrderStatus::Pending,
        OrderStatus::Accepted,
        OrderStatus::Preparing,
        OrderStatus::Ready,
        OrderStatus::Served,
        OrderStatus::Completed,
    ];

    for ($i = 1; $i < count($states); $i++) {
        $from = $states[$i - 1];
        $to = $states[$i];

        expect($machine->canTransition($from, $to))->toBeTrue();

        $machine->transition($from->value, $to->value);
    }
});

it('allows cancellation only from pending or accepted', function () {
    $machine = stateMachine();

    foreach ([OrderStatus::Pending, OrderStatus::Accepted] as $from) {
        expect($machine->canTransition($from, OrderStatus::Cancelled))->toBeTrue();
    }

    foreach ([OrderStatus::Preparing, OrderStatus::Ready, OrderStatus::Served, OrderStatus::Completed] as $from) {
        expect($machine->canTransition($from, OrderStatus::Cancelled))->toBeFalse();
    }
});

it('rejects illegal transitions with an exception', function () {
    stateMachine()->transition(OrderStatus::Pending->value, OrderStatus::Served->value);
})->throws(InvalidStateTransitionException::class);

it('does not allow completed or cancelled orders to move', function () {
    $machine = stateMachine();

    expect($machine->canTransition(OrderStatus::Completed, OrderStatus::Ready))->toBeFalse();

    $machine->transition(OrderStatus::Completed->value, OrderStatus::Ready->value);
})->throws(InvalidStateTransitionException::class);