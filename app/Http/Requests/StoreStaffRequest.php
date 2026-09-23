<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // route middleware already enforces role:admin
    }

    public function rules(): array
    {
        $isCreate = $this->routeIs('users.store');

        return [
            'name'     => ['required', 'string', 'max:100'],
            'username' => [
                'required', 'string', 'max:50', 'alpha_dash',
                Rule::unique('users', 'username')->ignore($this->route('user')?->user_id, 'user_id'),
            ],
            // role is only meaningful on create — updates don't change it
            'role'     => [$isCreate ? 'required' : 'nullable', Rule::in(['admin', 'cashier'])],
            'position' => ['nullable', 'string', 'max:50'],
            // password only on create; the Users page has a separate
            // resetPassword action for changes
            'password' => [$isCreate ? 'required' : 'nullable', 'string', 'min:8'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.unique'  => 'That username is already taken.',
            'username.alpha_dash' => 'Username may only contain letters, numbers, dashes, and underscores.',
            'password.min'     => 'Password must be at least 8 characters.',
        ];
    }
}