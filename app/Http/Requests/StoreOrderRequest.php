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
            // No digits. Minimum 3 characters so "as" / "a" are rejected.
            'dc_name' => [
                Rule::requiredIf($hasDiscount),
                'nullable',
                'string',
                'min:3',
                'max:100',
                'regex:/^[\p{L}\s\.\'\-]+$/u',
            ],

            // Senior ID: OSCA-issued, varies by LGU. Uppercase letters, digits,
            // dashes, spaces, slashes, dots. Minimum 4 characters.
            // PWD ID: strict national RR-PPMM-BBB-NNNNNNN format.
            'dc_id_number' => [
                Rule::requiredIf($hasDiscount),
                'nullable',
                'string',
                'max:50',
                'min:4',
                Rule::when($hasDiscount && $discountType === 'pwd', [
                    'regex:/^\d{2}-\d{4}-\d{3}-\d{7}$/',
                ]),
                Rule::when($hasDiscount && $discountType === 'senior', [
                    'regex:/^[A-Z0-9\-\s\.\/]+$/',
                ]),
            ],

            'payment_method' => ['required', Rule::in(['cash', 'gcash'])],
            'amount_tendered' => [Rule::requiredIf($paymentMethod === 'cash'), 'nullable', 'numeric', 'min:0'],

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

        // Normalize discount metadata before validation runs: trim whitespace,
        // title-case the name, uppercase the ID. This way "john doe" and
        // "john doe " both validate and store the same way the UI shows them.
        $data = ['items' => $items];

        if ($this->filled('dc_name')) {
            $data['dc_name'] = $this->titleCaseName((string) $this->input('dc_name'));
        }

        if ($this->filled('dc_id_number')) {
            $data['dc_id_number'] = strtoupper(trim((string) $this->input('dc_id_number')));
        }

        $this->merge($data);
    }

    /**
     * Title-case a name: "john doe" → "John Doe", "JUAN DELA CRUZ" → "Juan Dela Cruz".
     * Handles hyphens ("mary-jane" → "Mary-Jane") and apostrophes
     * ("o'brien" → "O'Brien") by capitalizing the letter after each separator.
     */
    private function titleCaseName(string $value): string
    {
        $value = trim($value);

        // Use multibyte-safe title-casing per word, then re-capitalize after
        // hyphens and apostrophes which ucwords doesn't always catch.
        $value = mb_convert_case($value, MB_CASE_TITLE, 'UTF-8');

        // Ensure the letter after - or ' is also uppercased.
        $value = preg_replace_callback(
            '/([\-\'])(\p{L})/u',
            fn ($m) => $m[1] . mb_strtoupper($m[2], 'UTF-8'),
            $value
        );

        return $value;
    }

    public function messages(): array
    {
        return [
            'dc_name.required' => 'Enter the cardholder\'s name for this discount.',
            'dc_name.min' => 'Cardholder name looks too short — enter the full name.',
            'dc_name.regex' => 'Cardholder name cannot contain numbers.',

            'dc_id_number.required' => 'Enter the cardholder\'s ID number for this discount.',
            'dc_id_number.min' => 'ID number looks too short — enter the full ID from the card.',
            'dc_id_number.regex' => 'PWD ID must follow the format RR-PPMM-BBB-NNNNNNN (e.g. 01-0203-000-0000001).',

            'gcash_trans_no.required' => 'Enter the GCash reference number.',
            'gcash_trans_no.digits' => 'GCash reference number must be exactly 13 digits.',

            'amount_tendered.required' => 'Enter the amount tendered.',
        ];
    }
}