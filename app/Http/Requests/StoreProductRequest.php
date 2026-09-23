<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'menu_name' => ['required', 'string', 'max:100'],
            'category' => ['required', Rule::in(['woku_fan', 'fruit_soda', 'canned_drink'])],
            'base_price' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'has_toppings' => ['nullable', 'boolean'],
            'recipe' => ['required', 'array', 'min:1'],
            'recipe.*.ingredient_id' => ['required', 'integer', 'exists:ingredients,ingredient_id'],
            'recipe.*.quantity' => ['required', 'numeric', 'min:0.01'],
        ];
    }

    public function messages(): array
    {
        return [
            'recipe.required' => 'Add at least one ingredient to the recipe.',
        ];
    }
}
