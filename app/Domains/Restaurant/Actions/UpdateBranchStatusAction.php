<?php

namespace App\Domains\Restaurant\Actions;

use App\Domains\Restaurant\Models\Branch;

class UpdateBranchStatusAction
{
    public function run(Branch $branch, bool $active): Branch
    {
        $branch->forceFill(['is_active' => $active])->save();

        return $branch->fresh();
    }
}
