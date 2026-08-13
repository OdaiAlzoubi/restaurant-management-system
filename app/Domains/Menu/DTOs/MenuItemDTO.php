<?php

namespace App\Domains\Menu\DTOs;

use App\Shared\DTOs\BaseDTO;

class MenuItemDTO extends BaseDTO
{
    /**
     * @param  array<int, array{branch_id: int, price_override: string|null, is_available_override: bool|null}>  $branchOverrides
     */
    public function __construct(
        public readonly int $restaurantId,
        public readonly int $menuCategoryId,
        public readonly array $name,
        public readonly ?array $description,
        public readonly string $price,
        public readonly bool $isActive,
        public readonly bool $isAvailable,
        public readonly array $branchOverrides = [],
    ) {}

    public function toArray(): array
    {
        return [
            'restaurant_id' => $this->restaurantId,
            'menu_category_id' => $this->menuCategoryId,
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->price,
            'is_active' => $this->isActive,
            'is_available' => $this->isAvailable,
            'branch_overrides' => $this->branchOverrides,
        ];
    }

    public static function fromArray(array $data): static
    {
        return new static(
            restaurantId: (int) $data['restaurant_id'],
            menuCategoryId: (int) $data['menu_category_id'],
            name: (array) $data['name'],
            description: isset($data['description']) ? (array) $data['description'] : null,
            price: (string) $data['price'],
            isActive: (bool) ($data['is_active'] ?? true),
            isAvailable: (bool) ($data['is_available'] ?? true),
            branchOverrides: isset($data['branch_overrides']) ? (array) $data['branch_overrides'] : [],
        );
    }
}
