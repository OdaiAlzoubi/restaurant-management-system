<?php

namespace App\Domains\Restaurant\Actions;

use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\Restaurant;
use App\Domains\Restaurant\Repositories\BranchRepositoryInterface;
use Illuminate\Support\Facades\Validator;

class CreateBranchAction
{
    public function __construct(private BranchRepositoryInterface $branches) {}

    public function create(array $data, Restaurant $restaurant): Branch
    {
        Validator::make($data, [
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:255'],
            'name.ar' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:30'],
            'timezone' => ['nullable', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
        ])->validate();

        return $this->branches->create([
            'restaurant_id' => $restaurant->id,
            'name' => $data['name'],
            'code' => $data['code'] ?? null,
            'address' => $data['address'] ?? null,
            'phone' => $data['phone'] ?? null,
            'timezone' => $data['timezone'] ?? 'UTC',
            'is_active' => $data['is_active'] ?? true,
        ]);
    }
}
