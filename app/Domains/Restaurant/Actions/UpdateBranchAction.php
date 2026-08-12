<?php

namespace App\Domains\Restaurant\Actions;

use App\Domains\Restaurant\Models\Branch;

class UpdateBranchAction
{
    public function update(array $data, Branch $branch): Branch
    {
        $allowed = ['name', 'address', 'phone', 'timezone', 'is_active', 'code'];

        $branch->fill(array_intersect_key($data, array_flip($allowed)))->save();

        return $branch->fresh();
    }
}
