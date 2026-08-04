<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Menu\Repositories\MenuCategoryRepositoryInterface;

class ReorderCategoriesAction
{
    public function __construct(private MenuCategoryRepositoryInterface $categories)
    {
    }

    public function reorder(int $restaurantId, array $orderedIds): void
    {
        $this->categories->reorder($restaurantId, $orderedIds);
    }
}