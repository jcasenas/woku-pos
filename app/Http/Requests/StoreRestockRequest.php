<?php

namespace App\Http\Requests;

use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Services\StockUnits;
use Illuminate\Foundation\Http\FormRequest;

class StoreRestockRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Route middleware (role:admin,super_admin) already handled access.
        return true;
    }

    public function rules(): array
    {
        return [
            // "ingredient:12" or "product:3" (canned drinks are counted products)
            'stock_item' => ['required', 'regex:/^(ingredient|product):\d+$/'],
            'quantity_added' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'unit' => ['nullable', 'string', 'max:10'],
            // The total is worked out on the server: unit cost x quantity
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'entry_date' => ['required', 'date', 'before_or_equal:today'],
            'expiration_date' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'stock_item.required' => 'Pick what you restocked.',
            'stock_item.regex' => 'Pick what you restocked.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->has('stock_item')) {
                return;
            }

            [$kind, $id] = $this->stockItem();
            $unit = $this->input('unit');

            if ($kind === 'ingredient') {
                $ingredient = Ingredient::where('id', $id)->where('is_active', true)->first();

                if (! $ingredient) {
                    $validator->errors()->add('stock_item', 'That ingredient is archived or no longer exists.');
                } elseif (filled($unit) && ! array_key_exists($unit, StockUnits::optionsFor($ingredient->unit))) {
                    $validator->errors()->add('unit', "{$ingredient->name} can't be restocked in {$unit}.");
                }

                return;
            }

            $product = MenuItem::find($id);

            if (! $product || ! $product->isCounted()) {
                $validator->errors()->add('stock_item', 'That product can no longer be restocked here.');
            } elseif (filled($unit) && $unit !== 'can') {
                $validator->errors()->add('unit', 'Canned drinks are restocked by the can.');
            } elseif (! $validator->errors()->has('quantity_added')
                && (floor((float) $this->input('quantity_added')) != (float) $this->input('quantity_added'))) {
                $validator->errors()->add('quantity_added', 'Cans are counted in whole numbers.');
            }
        });
    }

    /**
     * @return array{0: string, 1: int} e.g. ['product', 3]
     */
    public function stockItem(): array
    {
        [$kind, $id] = explode(':', (string) $this->input('stock_item'));

        return [$kind, (int) $id];
    }
}
