<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfilePreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'locale' => ['required', Rule::in(['es', 'en'])],
            'timezone' => ['required', 'timezone'],
            'theme' => ['required', Rule::in(['light', 'dark'])],
        ];
    }
}
