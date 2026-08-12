<?php

namespace App\Domains\Restaurant\Actions;

use App\Domains\Restaurant\Models\DiningTable;

class UpdateTableAction
{
    public function update(array $data, DiningTable $table): DiningTable
    {
        $allowed = ['table_number', 'seats_count', 'status', 'status_reason'];

        $table->fill(array_intersect_key($data, array_flip($allowed)))->save();

        return $table->fresh();
    }
}
