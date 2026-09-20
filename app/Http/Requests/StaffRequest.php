<?php

namespace App\Http\Requests;

use App\Services\UserManager;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Shared by UserController@store and @update.
 */
class StaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        // On edit, the person being edited must be below the person editing
        $target = $this->route('user');

        return $target === null || app(UserManager::class)->canManage($this->user(), $target);
    }

    protected function prepareForValidation(): void
    {
        // Usernames are stored (and matched at login) in lowercase
        $this->merge(['username' => Str::lower(trim((string) $this->input('username')))]);
    }

    public function rules(): array
    {
        $editing = $this->route('user'); // null when adding
        $assignable = app(UserManager::class)->assignableRoles($this->user());

        return [
            'name' => ['required', 'string', 'max:100'],
            'username' => [
                'required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._@-]+$/',
                Rule::unique('users', 'username')->ignore($editing),
            ],
            'role' => ['required', Rule::in($assignable)],
            'position' => ['nullable', 'string', 'max:50'],
            // The temporary password is only asked for when adding; changing it later is "Reset Password"
            'password' => $editing ? [] : ['required', 'string', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'username.unique' => 'That username is already taken.',
            'username.regex' => 'Usernames can only use letters, numbers and . _ - @ (no spaces).',
            'role.in' => 'You are not allowed to give that role.',
        ];
    }
}
