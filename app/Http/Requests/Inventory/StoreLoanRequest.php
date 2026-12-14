<?php

namespace App\Http\Requests\Inventory;

use App\Models\ToolLoan;
use App\Support\IntegerInput;
use Illuminate\Foundation\Http\FormRequest;

class StoreLoanRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        IntegerInput::normalize($this, ['quantity']);
    }

    public function authorize(): bool
    {
        return $this->user()?->can('create', ToolLoan::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'tool_id' => 'required|exists:tools,id',
            'borrower_name' => 'required|string|max:160',
            'borrower_id_number' => 'required|string|max:30',
            'department' => 'required|string|max:160',
            'quantity' => 'required|integer|min:1',
        ];
    }
}
