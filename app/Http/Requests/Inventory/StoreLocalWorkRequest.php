<?php

namespace App\Http\Requests\Inventory;

use App\Models\LocalWork;
use App\Support\IntegerInput;
use Illuminate\Foundation\Http\FormRequest;

class StoreLocalWorkRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        IntegerInput::normalize($this, ['items']);
    }

    public function authorize(): bool
    {
        return $this->user()?->can('create', LocalWork::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'work' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.tool_id' => ['required', 'integer', 'distinct', 'exists:tools,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:9999'],
        ];
    }
}
