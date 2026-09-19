<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Any authenticated user with 'role:cashier,admin,super_admin' already
        // passed the route middleware — nothing extra to check per-order.
        return true;
    }

    public function rules(): array
    {
        return [
            'discount_type' => ['required', 'in:none,senior,pwd'],
            'payment_method' => ['required', 'in:cash,gcash'],
            'amount_tendered' => ['required_if:payment_method,cash', 'nullable', 'numeric', 'min:0'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.topping_id' => ['nullable', 'integer', 'exists:toppings,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Add at least one item before confirming the order.',
            'amount_tendered.required_if' => 'Enter the amount tendered for cash payments.',
        ];
    }
}
