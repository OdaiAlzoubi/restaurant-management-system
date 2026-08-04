<?php

namespace App\Shared\DTOs;

abstract class BaseDTO
{
    abstract public function toArray(): array;

    abstract public static function fromArray(array $data): static;
}
