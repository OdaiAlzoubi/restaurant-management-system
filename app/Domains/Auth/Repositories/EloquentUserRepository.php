<?php

namespace App\Domains\Auth\Repositories;

use App\Shared\Models\User;
use Illuminate\Contracts\Pagination\Paginator;

class EloquentUserRepository implements UserRepositoryInterface
{
    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    public function find(int $id): ?User
    {
        return User::find($id);
    }

    public function activeById(int $id): ?User
    {
        return User::where('id', $id)->where('is_active', true)->first();
    }

    public function paginatedActive(int $perPage = 20): Paginator
    {
        return User::where('is_active', true)
            ->with('roles')
            ->orderBy('name')
            ->paginate($perPage);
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

    public function count(): int
    {
        return User::count();
    }
}