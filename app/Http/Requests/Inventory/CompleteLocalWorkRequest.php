<?php

namespace App\Http\Requests\Inventory;

use App\Support\IntegerInput;
use Illuminate\Foundation\Http\FormRequest;

class CompleteLocalWorkRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        IntegerInput::normalize($this, ['returned']);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'returned' => ['required', 'array'],
            'returned.*' => ['required', 'integer', 'min:0'],
        ];
    }
}
