<?php

namespace App\Domains\Restaurant\Actions;

use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Repositories\TableRepositoryInterface;
use App\Domains\Restaurant\Services\QrCodeGeneratorService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CreateTableAction
{
    public function __construct(
        private TableRepositoryInterface $tables,
        private QrCodeGeneratorService $qrGenerator,
    ) {
    }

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

        do {
            $token = Str::random(48);
        } while ($this->tables->existsQrToken($token));

        $table = new DiningTable([
            'restaurant_id' => $branch->restaurant_id,
            'branch_id' => $branch->id,
            'table_number' => $data['table_number'],
            'seats_count' => $data['seats_count'],
            'qr_token' => $token,
            'status' => 'available',
        ]);

        $attributes = $table->getAttributes();
        $attributes['qr_image_path'] = $this->qrGenerator->generate($table);

        return $this->tables->create($attributes);
    }
}