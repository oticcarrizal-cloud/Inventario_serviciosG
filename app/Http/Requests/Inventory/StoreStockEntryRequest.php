<?php

namespace App\Http\Requests\Inventory;

use App\Models\Tool;
use App\Support\IntegerInput;
use Illuminate\Foundation\Http\FormRequest;

class StoreStockEntryRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        IntegerInput::normalize($this, ['quantity']);
    }

    public function authorize(): bool
    {
        return $this->user()?->can('create', Tool::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'tool_id' => 'required|exists:tools,id',
            'quantity' => 'required|integer|min:1|max:100000',
        ];
    }
}
