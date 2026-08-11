<?php

namespace App\Domains\Auth\DTOs;

use App\Shared\DTOs\BaseDTO;

class RegisterStaffDTO extends BaseDTO
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly ?string $phone,
        public readonly string $password,
        public readonly string $locale,
        public readonly ?int $restaurantId,
        public readonly ?int $branchId,
        public readonly string $role,
    ) {}

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'password' => $this->password,
            'locale' => $this->locale,
            'restaurant_id' => $this->restaurantId,
            'branch_id' => $this->branchId,
            'role' => $this->role,
        ];
    }

    public static function fromArray(array $data): static
    {
        return new static(
            name: (string) $data['name'],
            email: (string) $data['email'],
            phone: isset($data['phone']) ? (string) $data['phone'] : null,
            password: (string) $data['password'],
            locale: (string) ($data['locale'] ?? 'en'),
            restaurantId: isset($data['restaurant_id']) ? (int) $data['restaurant_id'] : null,
            branchId: isset($data['branch_id']) ? (int) $data['branch_id'] : null,
            role: (string) ($data['role'] ?? 'waiter'),
        );
    }
}
