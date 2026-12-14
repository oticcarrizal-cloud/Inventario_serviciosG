<?php

namespace App\Http\Requests\Inventory;

use App\Support\IntegerInput;
use Illuminate\Foundation\Http\FormRequest;

class CloseAttentionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        IntegerInput::normalize($this, ['returned']);
    }

    public function authorize(): bool
    {
        return $this->user()?->hasRole('administrador', 'director', 'asistente') ?? false;
    }

    public function rules(): array
    {
        return [
            'returned' => ['required', 'array'],
            'returned.*' => ['required', 'integer', 'min:0'],
        ];
    }
}
