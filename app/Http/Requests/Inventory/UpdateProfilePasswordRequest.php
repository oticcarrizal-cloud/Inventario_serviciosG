<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfilePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        $english = app()->getLocale() === 'en';

        return [
            'current_password.required' => $english ? 'Enter your current password.' : 'Ingresa tu contraseña actual.',
            'current_password.current_password' => $english ? 'The current password is incorrect.' : 'La contraseña actual no es correcta.',
            'password.required' => $english ? 'Enter a new password.' : 'Ingresa una contraseña nueva.',
            'password.min' => $english ? 'The new password must be at least :min characters.' : 'La contraseña nueva debe tener al menos :min caracteres.',
            'password.confirmed' => $english ? 'The password confirmation does not match.' : 'La confirmación de la contraseña no coincide.',
        ];
    }
}
