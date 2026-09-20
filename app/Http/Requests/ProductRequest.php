<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Adding a product (Inventory > Products).
 */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Route middleware (role:admin,super_admin) already handled access.
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('menu_items', 'name')],
            'category' => ['required', 'in:woku_fan,fruit_soda,canned_drink'],
            'base_price' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'has_toppings' => ['nullable', 'boolean'],
            'price_with_toppings' => ['nullable', 'numeric', 'min:0', 'max:99999.99'],
            // Canned drinks only
            'quantity_on_hand' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'min_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            // Made-to-order products only. Spork and Packaging are added to every cup automatically,
            // so they can't be picked here.
            'recipe' => ['nullable', 'array', 'max:30'],
            'recipe.*.ingredient_id' => [
                'nullable', 'required_with:recipe.*.quantity', 'integer',
                Rule::exists('ingredients', 'id')->where(fn ($query) => $query->where('is_active', true)->where('category', '!=', 'disposable')),
            ],
            'recipe.*.quantity' => ['nullable', 'required_with:recipe.*.ingredient_id', 'numeric', 'gt:0', 'max:99999.99'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'A product with that name already exists.',
            'recipe.*.ingredient_id.exists' => 'Pick an ingredient from the list for each recipe line.',
            'recipe.*.quantity.gt' => 'Each recipe quantity must be more than zero.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $madeToOrder = $this->input('category') !== 'canned_drink';

            if ($madeToOrder && $this->boolean('has_toppings') && blank($this->input('price_with_toppings'))) {
                $validator->errors()->add('price_with_toppings', 'Enter the price with toppings.');
            }
        });
    }
}
