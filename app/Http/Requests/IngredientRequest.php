<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * RECONSTRUCTED — the original wasn't in the files you sent, so this is
 * inferred from how InventoryController uses it. Compare against your real
 * IngredientRequest before dropping this in.
 */
class IngredientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ingredient_name' => ['required', 'string', 'max:100'],
            'category' => ['required', Rule::in(['raw', 'condiments', 'disposables'])],
            'unit' => ['required', Rule::in(['g', 'kg', 'ml', 'l', 'pc', 'tbsp', 'tsp', 'pack'])],
            'current_stock' => ['required', 'numeric', 'min:0'],
            'stock_threshold' => ['required', 'numeric', 'min:0'],
            'adjustment_reason' => [Rule::requiredIf($this->quantityWasEdited()), 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'adjustment_reason.required' => 'Give a reason for changing the stock count.',
        ];
    }

    /**
     * True when the submitted current_stock differs from the value the form
     * was opened with — same "don't overwrite a sale that just happened"
     * guard the old request had.
     */
    public function quantityWasEdited(): bool
    {
        if (! $this->filled('original_quantity')) {
            return false;
        }

        return (float) $this->input('current_stock') !== (float) $this->input('original_quantity');
    }
}
