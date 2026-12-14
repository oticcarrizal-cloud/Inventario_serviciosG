<?php

namespace App\Http\Requests\Inventory;

use App\Models\Budget;
use App\Support\IntegerInput;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBudgetRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        IntegerInput::normalize($this, ['year']);
    }

    public function authorize(): bool
    {
        return $this->user()?->can('update', Budget::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'amounts' => ['required', 'array'],
            'amounts.*' => ['nullable', 'numeric', 'min:0', 'max:99999999999'],
        ];
    }
}
