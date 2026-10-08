<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreToppingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // On update the route binds the topping; the unique check has to
        // ignore its own row or saving an unchanged name would fail.
        $toppingId = $this->route('topping')?->topping_id;

        return [
            'topping_name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('toppings', 'topping_name')->ignore($toppingId, 'topping_id'),
            ],
            'topping_type' => ['required', Rule::in(['base', 'extra'])],
            'price' => ['required', 'numeric', 'min:0', 'max:99999.99'],

            // At least one ingredient. Recipe ingredients are restricted to
            // active raw ingredients (checked in the controller's view
            // payload); this validates that whatever IDs come in exist.
            'recipe' => ['required', 'array', 'min:1'],
            'recipe.*.ingredient_id' => ['required', 'integer', 'exists:ingredients,ingredient_id'],
            'recipe.*.quantity' => ['required', 'numeric', 'min:0.01'],
        ];
    }

    public function messages(): array
    {
        return [
            'topping_name.unique' => 'A topping with that name already exists.',
            'topping_name.required' => 'Give the topping a name.',
            'recipe.required' => 'Add at least one ingredient to the recipe.',
            'recipe.min' => 'Add at least one ingredient to the recipe.',
        ];
    }
}