<?php

namespace App\Domains\Restaurant\Actions;

use App\Domains\Restaurant\Models\DiningTable;

class UpdateTableStatusAction
{
    public function run(DiningTable $table, string $status, ?string $reason = null): DiningTable
    {
        $table->forceFill([
            'status' => $status,
            'status_reason' => $reason ?? $table->status_reason,
        ])->save();

        return $table->fresh();
    }
}
