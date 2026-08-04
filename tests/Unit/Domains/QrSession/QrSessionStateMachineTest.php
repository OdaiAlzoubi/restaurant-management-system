<?php

use App\Domains\QrSession\Support\QrSessionStateMachine;
use App\Shared\Exceptions\InvalidStateTransitionException;

it('allows active to expired', function () {
    $machine = new QrSessionStateMachine();

    expect($machine->can('active', 'expired'))->toBeTrue();
    $machine->transition('active', 'expired');
})->expectNotToPerformAssertions();

it('allows active to closed', function () {
    $machine = new QrSessionStateMachine();

    expect($machine->can('active', 'closed'))->toBeTrue();
    $machine->transition('active', 'closed');
})->expectNotToPerformAssertions();

it('rejects expired back to active', function () {
    (new QrSessionStateMachine())->transition('expired', 'active');
})->throws(InvalidStateTransitionException::class);

it('rejects closed back to active', function () {
    (new QrSessionStateMachine())->transition('closed', 'active');
})->throws(InvalidStateTransitionException::class);

it('rejects closed to expired', function () {
    (new QrSessionStateMachine())->transition('closed', 'expired');
})->throws(InvalidStateTransitionException::class);

it('rejects expired to closed', function () {
    (new QrSessionStateMachine())->transition('expired', 'closed');
})->throws(InvalidStateTransitionException::class);

it('rejects unknown states', function () {
    (new QrSessionStateMachine())->transition('active', 'bogus');
})->throws(InvalidStateTransitionException::class);
