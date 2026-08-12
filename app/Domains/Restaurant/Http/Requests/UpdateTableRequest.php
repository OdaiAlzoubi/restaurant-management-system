<?php

namespace App\Domains\Restaurant\Http\Requests;

use App\Domains\Restaurant\Models\DiningTable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('table'));
    }

    public function rules(): array
    {
        $table = $this->route('table');

        return [
            'table_number' => [
                'required',
                'string',
                'max:20',
                Rule::unique('dining_tables', 'table_number')
                    ->where('branch_id', $table?->branch_id)
                    ->ignore($table?->id),
            ],
            'seats_count' => ['required', 'integer', 'min:1', 'max:50'],
            'status' => ['required', 'in:available,occupied,reserved,inactive'],
            'status_reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}