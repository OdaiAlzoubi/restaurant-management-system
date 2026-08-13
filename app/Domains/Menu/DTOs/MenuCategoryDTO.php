<?php

namespace App\Domains\Menu\DTOs;

use App\Shared\DTOs\BaseDTO;

class MenuCategoryDTO extends BaseDTO
{
    public function __construct(
        public readonly int $restaurantId,
        public readonly array $name,
        public readonly ?array $description,
        public readonly bool $isActive,
    ) {}

    public function toArray(): array
    {
        return [
            'restaurant_id' => $this->restaurantId,
            'name' => $this->name,
            'description' => $this->description,
            'is_active' => $this->isActive,
        ];
    }

    public static function fromArray(array $data): static
    {
        return new static(
            restaurantId: (int) $data['restaurant_id'],
            name: (array) $data['name'],
            description: isset($data['description']) ? (array) $data['description'] : null,
            isActive: (bool) ($data['is_active'] ?? true),
        );
    }
}
