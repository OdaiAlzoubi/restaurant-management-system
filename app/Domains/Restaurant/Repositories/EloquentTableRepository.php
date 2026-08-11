<?php

namespace App\Domains\Restaurant\Repositories;

use App\Domains\Restaurant\Models\DiningTable;
use Illuminate\Contracts\Pagination\Paginator;

class EloquentTableRepository implements TableRepositoryInterface
{
    public function find(int $id): ?DiningTable
    {
        return DiningTable::find($id);
    }

    public function create(array $attributes): DiningTable
    {
        return DiningTable::create($attributes);
    }

    public function update(DiningTable $table, array $attributes): DiningTable
    {
        $table->fill($attributes)->save();

        return $table->fresh();
    }

    public function delete(DiningTable $table): void
    {
        $table->delete();
    }

    public function paginatedForBranch(int $branchId, int $perPage = 20): Paginator
    {
        return DiningTable::where('branch_id', $branchId)
            ->orderBy('table_number')
            ->paginate($perPage);
    }

    public function findByQrToken(string $token): ?DiningTable
    {
        return DiningTable::where('qr_token', $token)->first();
    }

    public function existsQrToken(string $token): bool
    {
        return DiningTable::where('qr_token', $token)->exists();
    }
}
