<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRestockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ingredient_id' => ['required', 'integer', 'exists:ingredients,ingredient_id'],
            'quantity_added' => ['required', 'numeric', 'min:0.01'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'entry_date' => ['required', 'date'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:entry_date'],
            'receipt_no' => ['nullable', 'string', 'max:50'],
        ];
    }
}
