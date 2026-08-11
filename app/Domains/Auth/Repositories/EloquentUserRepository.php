<?php

namespace App\Domains\Auth\Repositories;

use App\Shared\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentUserRepository implements UserRepositoryInterface
{
    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    public function paginateForRestaurant(?int $restaurantId, array $filters = []): LengthAwarePaginator
    {
        return User::query()
            ->when($restaurantId !== null, fn ($q) => $q->where('restaurant_id', $restaurantId))
            ->when(array_key_exists('is_active', $filters), fn ($q) => $q->where('is_active', (bool) $filters['is_active']))
            ->when(
                ! empty($filters['search']),
                fn ($q) => $q->where(fn ($sub) => $sub
                    ->where('name', 'like', '%'.$filters['search'].'%')
                    ->orWhere('email', 'like', '%'.$filters['search'].'%'))
            )
            ->with('roles')
            ->orderBy('name')
            ->paginate(20);
    }

    public function activeStaff(?int $restaurantId = null): Collection
    {
        return User::query()
            ->when($restaurantId !== null, fn ($q) => $q->where('restaurant_id', $restaurantId))
            ->where('is_active', true)
            ->with('roles')
            ->orderBy('name')
            ->get();
    }

    public function create(array $attributes): User
    {
        return User::create($attributes);
    }

    public function update(User $user, array $attributes): User
    {
        $user->fill($attributes)->save();

        return $user->fresh();
    }
}
