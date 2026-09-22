<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * RECONSTRUCTED — the original wasn't in the files you sent, so this is
 * inferred from how PosController/OrderService use it. Compare against your
 * real StoreOrderRequest before dropping this in.
 *
 * `items.*.topping_id` (single) is now `items.*.topping_ids` (up to one
 * base + one extra) — OrderService does the base/extra-count validation
 * itself, since that depends on which toppings were actually selected.
 */
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'discount_type' => ['required', Rule::in(['none', 'senior', 'pwd'])],
            'payment_method' => ['required', Rule::in(['cash', 'gcash'])],
            'amount_tendered' => [Rule::requiredIf($this->input('payment_method') === 'cash'), 'nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer', 'exists:menu_items,menu_item_id'],
            'items.*.topping_ids' => ['nullable', 'array', 'max:2'],
            'items.*.topping_ids.*' => ['integer', 'exists:toppings,topping_id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }
}
