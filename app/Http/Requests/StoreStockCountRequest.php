<?php

namespace App\Http\Requests;

use App\Models\Ingredient;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreStockCountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'counts' => ['required', 'array', 'min:1'],
            'counts.*' => ['required', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'array'],
            'remarks.*' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * The form is built server-side from the active ingredient list, so a
     * stray key here means tampering, not a typo — reject the whole thing
     * rather than silently dropping it.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $submitted = array_keys($this->input('counts', []));
            $valid = Ingredient::where('is_active', true)->whereIn('ingredient_id', $submitted)->pluck('ingredient_id')->all();

            if (count(array_diff($submitted, $valid)) > 0) {
                $validator->errors()->add('counts', 'One or more ingredients in this count are no longer active.');
            }
        });
    }

    protected function prepareForValidation(): void
    {
        $counts = $this->input('counts', []);
        $remarks = $this->input('remarks', []);

        // Drop blank count inputs — the form posts every field by name,
        // including the ones the user left empty.
        $counts = array_filter($counts, fn ($value) => $value !== '' && $value !== null);

        // Keep remarks only for ingredients that have a count
        $remarks = array_intersect_key($remarks, $counts);

        $this->merge([
            'counts' => $counts,
            'remarks' => $remarks,
        ]);
    }
}
