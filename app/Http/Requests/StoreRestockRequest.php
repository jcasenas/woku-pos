<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * RECONSTRUCTED — the original wasn't in the files you sent, so this is
 * inferred from how RestockController/StockService use it. Compare against
 * your real StoreRestockRequest before dropping this in.
 *
 * Simplified from the old version: it used to branch between an ingredient
 * and a counted product (stockItem()). Everything restocks as an ingredient
 * now, so that branching is gone.
 *
 * Note: stock_ins has no free-text notes column, only receipt_no — the old
 * "notes" field on a restock entry doesn't have anywhere to go anymore.
 */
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
            'quantity_added' => ['required', 'numeric', 'min:0.01'],
            'unit' => ['nullable', 'string'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'entry_date' => ['required', 'date'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:entry_date'],
            'receipt_no' => ['nullable', 'string', 'max:50'],
        ];
    }
}
