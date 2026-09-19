<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRestockRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Route middleware (role:cashier,admin,super_admin) already handled access.
        return true;
    }

    public function rules(): array
    {
        return [
            'ingredient_id' => ['required', 'integer', Rule::exists('ingredients', 'id')->where('is_active', true)],
            'quantity_added' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'entry_date' => ['required', 'date', 'before_or_equal:today'],
            'expiration_date' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'ingredient_id.required' => 'Pick the ingredient you restocked.',
            'ingredient_id.exists' => 'That ingredient is archived or no longer exists.',
        ];
    }
}
