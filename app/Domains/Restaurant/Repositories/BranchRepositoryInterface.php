<?php

namespace App\Domains\Restaurant\Repositories;

use App\Domains\Restaurant\Models\Branch;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Collection;

interface BranchRepositoryInterface
{
    public function find(int $id): ?Branch;

    public function allForRestaurant(int $restaurantId): Collection;

    public function create(array $attributes): Branch;

    public function update(Branch $branch, array $attributes): Branch;

    public function delete(Branch $branch): void;

    public function paginatedForRestaurant(int $restaurantId, int $perPage = 20): Paginator;
}
