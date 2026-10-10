<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIngredientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $creating = $this->routeIs('inventory.store');

        $units = ['g', 'kg', 'ml', 'l', 'pc', 'tbsp', 'tsp', 'pack', 'bundle'];

        return [
            'ingredient_name' => ['required', 'string', 'max:100'],
            'category' => ['required', Rule::in(['raw', 'condiments', 'beverages', 'disposables'])],
            'unit' => ['required', Rule::in($units)],

            // Optional shelf-count override. When null, the cashier counts
            // in the recipe unit and the factor is ignored.
            'stock_unit' => ['nullable', Rule::in($units)],
            'stock_unit_factor' => ['nullable', 'numeric', 'min:0.000001'],

            'stock_threshold' => ['required', 'numeric', 'min:0'],
            'current_stock' => [$creating ? 'required' : 'nullable', 'numeric', 'min:0'],

            // The reason is optional. When it's present, it becomes the
            // remark on the correction's stock_count observation; when
            // it's absent, the observation just has no remark. The
            // correction flow itself runs either way.
            'adjustment_reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * True when the submitted current_stock differs from the value the form
     * was opened with (a hidden `original_quantity` field the edit form
     * should render) — so a sale that happened while the modal was open
     * doesn't get silently overwritten by a stale number.
     */
    public function quantityWasEdited(): bool
    {
        if (! $this->filled('current_stock') || ! $this->filled('original_quantity')) {
            return false;
        }

        return (float) $this->input('current_stock') !== (float) $this->input('original_quantity');
    }
}