<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * RECONSTRUCTED — the original wasn't in the files you sent, so this is
 * inferred from how ProductController/ProductService use it. Compare against
 * your real ProductRequest before dropping this in.
 *
 * Every product now needs a recipe, canned drinks included (their recipe is
 * one ingredient — the can itself — at a quantity of 1).
 */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $hasToppings = filter_var($this->input('has_toppings'), FILTER_VALIDATE_BOOLEAN);

        return [
            'menu_name' => ['required', 'string', 'max:100'],
            'category' => ['required', Rule::in(['woku_fan', 'fruit_soda', 'canned_drink'])],
            'base_price' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'has_toppings' => ['nullable', 'boolean'],
            'price_with_toppings' => [Rule::requiredIf($hasToppings), 'nullable', 'numeric', 'min:0', 'max:99999.99'],
            'recipe' => ['required', 'array', 'min:1'],
            'recipe.*.ingredient_id' => ['required', 'integer', 'exists:ingredients,ingredient_id'],
            'recipe.*.quantity' => ['required', 'numeric', 'min:0.01'],
        ];
    }

    public function messages(): array
    {
        return [
            'price_with_toppings.required' => 'Enter the price with toppings.',
            'recipe.required' => 'Add at least one ingredient to the recipe.',
        ];
    }
}
