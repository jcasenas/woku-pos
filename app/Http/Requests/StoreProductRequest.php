<?php

namespace App\Http\Requests;

use App\Models\MenuItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $category = $this->input('category');
            $recipe = $this->input('recipe', []);

            // Canned drinks have a 1:1 recipe — the can itself. Anything
            // else breaks the void/restock logic in OrderController,
            // which assumes every recipe line is a physical can that
            // can be put back on the shelf.
            if ($category === 'canned_drink') {
                $nonBlank = array_filter($recipe, fn ($row) => filled($row['ingredient_id'] ?? null));

                if (count($nonBlank) !== 1) {
                    $validator->errors()->add(
                        'recipe',
                        'A canned drink must have exactly one ingredient in its recipe (the can itself).',
                    );
                }
            }

            // If the product being edited is currently a canned drink,
            // its category is locked. Switching it out would orphan the
            // historical stock_out rows that assumed the 1:1 can model.
            $menuItem = $this->route('menuItem');
            if ($menuItem instanceof MenuItem && $menuItem->category === 'canned_drink' && $category !== 'canned_drink') {
                $validator->errors()->add(
                    'category',
                    'A canned drink\'s category cannot be changed. Archive this product and create a new one if it needs to move categories.',
                );
            }

            // If the product is NOT a canned drink but is being changed
            // INTO one, we allow it — the recipe has already been
            // validated above to be 1 line.
        });
    }
}