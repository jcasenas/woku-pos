<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared by InventoryController@store and @update.
 */
class IngredientRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Route middleware (role:admin,super_admin) already handled access.
        return true;
    }

    public function rules(): array
    {
        return [
            // ->ignore() is null on create, and the ingredient being edited on update
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('ingredients', 'name')->ignore($this->route('ingredient')),
            ],
            'category' => ['required', 'in:condiment,raw,disposable'],
            'unit' => ['required', 'in:g,kg,ml,l,pc,tbsp,tsp,pack'],
            'quantity_on_hand' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'original_quantity' => ['nullable', 'numeric'],
            'min_stock_threshold' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'cost_per_unit' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            // Only kept for category = raw. To force a date on every raw item,
            // change this to ['required_if:category,raw', 'nullable', 'date'].
            'expiration_date' => ['nullable', 'date'],
            'adjustment_reason' => [
                Rule::requiredIf(fn () => $this->quantityWasEdited()),
                'nullable', 'string', 'max:255',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'An ingredient with that name already exists (check the archived list too).',
            'adjustment_reason.required' => 'Give a reason for changing the stock quantity.',
        ];
    }

    /**
     * True when an admin changed quantity_on_hand in the edit modal, compared to
     * the number the modal showed when it opened (not the live DB value, which
     * a sale may have changed in the meantime).
     */
    public function quantityWasEdited(): bool
    {
        return $this->isMethod('PUT')
            && round((float) $this->input('quantity_on_hand'), 2) !== round((float) $this->input('original_quantity'), 2);
    }
}
