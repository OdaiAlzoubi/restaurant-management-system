<?php

namespace App\Domains\Auth\Repositories;

use App\Shared\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface UserRepositoryInterface
{
    public function findByEmail(string $email): ?User;

    public function paginateForRestaurant(?int $restaurantId, array $filters = []): LengthAwarePaginator;

    public function activeStaff(?int $restaurantId = null): Collection;

    public function create(array $attributes): User;

    public function update(User $user, array $attributes): User;
}
