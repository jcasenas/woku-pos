<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $discountType = $this->input('discount_type');
        $paymentMethod = $this->input('payment_method');

        return [
            'discount_type' => ['required', Rule::in(['none', 'senior', 'pwd'])],
            'dc_name' => [Rule::requiredIf($discountType !== 'none'), 'nullable', 'string', 'max:100'],
            'dc_id_number' => [Rule::requiredIf($discountType !== 'none'), 'nullable', 'string', 'max:50'],

            'payment_method' => ['required', Rule::in(['cash', 'gcash'])],
            'amount_tendered' => [Rule::requiredIf($paymentMethod === 'cash'), 'nullable', 'numeric', 'min:0'],
            'gcash_trans_no' => [Rule::requiredIf($paymentMethod === 'gcash'), 'nullable', 'string', 'max:50'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer', 'exists:menu_items,menu_item_id'],
            'items.*.topping_ids' => ['nullable', 'array', 'max:2'],
            'items.*.topping_ids.*' => ['integer', 'exists:toppings,topping_id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }
    
    protected function prepareForValidation(): void
    {
        $items = $this->input('items', []);

        foreach ($items as $i => $line) {
            if (isset($line['topping_ids']) && is_array($line['topping_ids'])) {
                $items[$i]['topping_ids'] = array_values(array_filter(
                    $line['topping_ids'],
                    fn ($id) => $id !== '' && $id !== null
                ));
            } else {
                $items[$i]['topping_ids'] = [];
            }
        }

        $this->merge(['items' => $items]);
    }

    public function messages(): array
    {
        return [
            'dc_name.required' => 'Enter the cardholder\'s name for this discount.',
            'dc_id_number.required' => 'Enter the cardholder\'s ID number for this discount.',
            'gcash_trans_no.required' => 'Enter the GCash reference number.',
            'amount_tendered.required' => 'Enter the amount tendered.',
        ];
    }
}