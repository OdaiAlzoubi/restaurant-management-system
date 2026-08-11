<?php

namespace App\Domains\Restaurant\Repositories;

use App\Domains\Restaurant\Models\DiningTable;
use Illuminate\Contracts\Pagination\Paginator;

interface TableRepositoryInterface
{
    public function find(int $id): ?DiningTable;

    public function create(array $attributes): DiningTable;

    public function update(DiningTable $table, array $attributes): DiningTable;

    public function delete(DiningTable $table): void;

    public function paginatedForBranch(int $branchId, int $perPage = 20): Paginator;

    public function findByQrToken(string $token): ?DiningTable;

    public function existsQrToken(string $token): bool;
}
