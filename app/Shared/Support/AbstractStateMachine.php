<?php

namespace App\Shared\Support;

use App\Shared\Contracts\StateMachineInterface;
use App\Shared\Exceptions\InvalidStateTransitionException;

abstract class AbstractStateMachine implements StateMachineInterface
{
    protected array $allowedTransitions = [];

    public function can(string $from, string $to): bool
    {
        return isset($this->allowedTransitions[$from]) && in_array($to, $this->allowedTransitions[$from], true);
    }

    public function transition(string $from, string $to): void
    {
        if (! $this->can($from, $to)) {
            throw new InvalidStateTransitionException(
                sprintf('Illegal state transition from "%s" to "%s".', $from, $to)
            );
        }

        $this->apply($from, $to);
    }

    abstract protected function apply(string $from, string $to): void;
}
