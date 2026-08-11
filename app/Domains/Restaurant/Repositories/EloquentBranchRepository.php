<?php

namespace App\Domains\Restaurant\Repositories;

use App\Domains\Restaurant\Models\Branch;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Collection;

class EloquentBranchRepository implements BranchRepositoryInterface
{
    public function find(int $id): ?Branch
    {
        return Branch::find($id);
    }

    public function allForRestaurant(int $restaurantId): Collection
    {
        return Branch::where('restaurant_id', $restaurantId)->orderBy('id')->get();
    }

    public function create(array $attributes): Branch
    {
        return Branch::create($attributes);
    }

    public function update(Branch $branch, array $attributes): Branch
    {
        $branch->fill($attributes)->save();

        return $branch->fresh();
    }

    public function delete(Branch $branch): void
    {
        $branch->delete();
    }

    public function paginatedForRestaurant(int $restaurantId, int $perPage = 20): Paginator
    {
        return Branch::where('restaurant_id', $restaurantId)
            ->withCount('tables')
            ->orderBy('id')
            ->paginate($perPage);
    }
}
