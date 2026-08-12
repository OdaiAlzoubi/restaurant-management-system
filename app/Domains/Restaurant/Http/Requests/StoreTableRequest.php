<?php

namespace App\Domains\Restaurant\Http\Requests;

use App\Domains\Restaurant\Models\DiningTable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', DiningTable::class);
    }

    public function rules(): array
    {
        $branch = $this->route('branch');

        return [
            'table_number' => [
                'required',
                'string',
                'max:20',
                Rule::unique('dining_tables', 'table_number')->where('branch_id', $branch?->id),
            ],
            'seats_count' => ['required', 'integer', 'min:1', 'max:50'],
            'status_reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
