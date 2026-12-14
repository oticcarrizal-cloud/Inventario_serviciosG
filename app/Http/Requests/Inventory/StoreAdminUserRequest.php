<?php

namespace App\Http\Requests\Inventory;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdminUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('administrador') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'username' => ['required', 'string', 'min:3', 'max:60', 'alpha_dash:ascii', 'unique:users,username'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => $this->passwordRules(['required']),
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
        ];
    }

    private function passwordRules(array $prefix): array
    {
        return array_merge($prefix, ['string', 'min:10', 'regex:/[A-Z]/', 'regex:/[a-z]/', 'regex:/[0-9]/', 'regex:/[^A-Za-z0-9]/']);
    }
}
