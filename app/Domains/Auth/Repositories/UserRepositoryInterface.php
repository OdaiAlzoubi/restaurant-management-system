<?php

namespace App\Domains\Auth\Repositories;

use App\Shared\Models\User;
use Illuminate\Contracts\Pagination\Paginator;

interface UserRepositoryInterface
{
    public function findByEmail(string $email): ?User;

    public function find(int $id): ?User;

    public function activeById(int $id): ?User;

    public function paginatedActive(int $perPage = 20): Paginator;

    public function create(array $attributes): User;

    public function update(User $user, array $attributes): User;

    public function count(): int;
}