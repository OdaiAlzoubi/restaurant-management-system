<?php

namespace App\Shared\Contracts;

interface StateMachineInterface
{
    public function can(string $from, string $to): bool;

    public function transition(string $from, string $to): void;
}
