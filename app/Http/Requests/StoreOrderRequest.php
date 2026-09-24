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
        $hasDiscount = $discountType !== 'none';

        return [
            'discount_type' => ['required', Rule::in(['none', 'senior', 'pwd'])],

            // Cardholder name: letters, spaces, periods, apostrophes, hyphens.
            // No digits — this field is a name, not an ID.
            'dc_name' => [
                Rule::requiredIf($hasDiscount),
                'nullable',
                'string',
                'max:100',
                'regex:/^[\p{L}\s\.\'\-]+$/u',
            ],

            // Senior IDs vary by municipality. PWD IDs are supposed to follow
            // RR-PPMM-BBB-NNNNNNN, but old cards and non-standard issuances
            // still exist. We accept any plausible ID string rather than
            // blocking the sale on a card the cashier can't reformat.
            // The number gets printed on the receipt verbatim, which is what
            // compliance actually needs.
            'dc_id_number' => [
                Rule::requiredIf($hasDiscount),
                'nullable',
                'string',
                'max:50',
                'min:4',
                'regex:/^[A-Za-z0-9\-\s\.]+$/',
            ],

            'payment_method' => ['required', Rule::in(['cash', 'gcash'])],
            'amount_tendered' => [Rule::requiredIf($paymentMethod === 'cash'), 'nullable', 'numeric', 'min:0'],

            // GCash reference is machine-generated: exactly 13 digits.
            'gcash_trans_no' => [
                Rule::requiredIf($paymentMethod === 'gcash'),
                'nullable',
                'string',
                'digits:13',
            ],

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
            'dc_name.regex' => 'Cardholder name cannot contain numbers.',

            'dc_id_number.required' => 'Enter the cardholder\'s ID number for this discount.',
            'dc_id_number.regex' => 'ID number can only contain letters, numbers, dashes, spaces, and dots.',
            'dc_id_number.min' => 'ID number looks too short — enter the full ID from the card.',

            'gcash_trans_no.required' => 'Enter the GCash reference number.',
            'gcash_trans_no.digits' => 'GCash reference number must be exactly 13 digits.',

            'amount_tendered.required' => 'Enter the amount tendered.',
        ];
    }
}