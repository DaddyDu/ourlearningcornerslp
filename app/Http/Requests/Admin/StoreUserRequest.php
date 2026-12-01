<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAdminPermission('users', 'write') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'string', Rule::enum(UserRole::class)],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'is_super_admin' => ['boolean'],
            'admin_permissions' => ['nullable', 'array'],
        ];

        foreach (User::ADMIN_MODULES as $module) {
            $rules["admin_permissions.{$module}"] = ['nullable', 'array'];
            $rules["admin_permissions.{$module}.read"] = ['boolean'];
            $rules["admin_permissions.{$module}.write"] = ['boolean'];
            $rules["admin_permissions.{$module}.update"] = ['boolean'];
            $rules["admin_permissions.{$module}.delete"] = ['boolean'];
        }

        return $rules;
    }
}
