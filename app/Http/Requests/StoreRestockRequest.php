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

            // Whole units only. The restock form restricts the input to
            // integers client-side; the server mirrors it so a crafted
            // POST can't slip a fractional quantity past validation.
            'quantity_added' => ['required', 'integer', 'min:1'],

            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'entry_date' => ['required', 'date'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:entry_date'],
            'receipt_no' => ['nullable', 'string', 'max:50'],
        ];
    }
}