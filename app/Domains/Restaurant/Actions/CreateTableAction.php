<?php

namespace App\Domains\Restaurant\Actions;

use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Services\TableQrTokenGenerator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CreateTableAction
{
    public function create(array $data, Branch $branch): DiningTable
    {
        Validator::make($data, [
            'table_number' => [
                'required',
                'string',
                'max:20',
                Rule::unique('dining_tables', 'table_number')->where('branch_id', $branch->id),
            ],
            'seats_count' => ['required', 'integer', 'min:1', 'max:50'],
        ])->validate();

        $table = null;

        (new TableQrTokenGenerator)->generateUnique(function (string $token) use ($data, $branch, &$table): void {
            $table = new DiningTable;
            $table->forceFill([
                'restaurant_id' => $branch->restaurant_id,
                'branch_id' => $branch->id,
                'table_number' => $data['table_number'],
                'seats_count' => $data['seats_count'],
                'qr_token' => $token,
                'status' => 'available',
            ]);
            $table->save();
        });

        return $table;
    }
}
