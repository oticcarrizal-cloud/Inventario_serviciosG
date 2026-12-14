<?php

namespace App\Http\Requests\Inventory;

use App\Models\ToolIncident;
use App\Support\IntegerInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIncidentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        IntegerInput::normalize($this, ['quantity']);
    }

    public function authorize(): bool
    {
        return $this->user()?->can('create', ToolIncident::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'tool_id' => 'nullable|exists:tools,id',
            'type' => ['required', Rule::in(ToolIncident::TYPES)],
            'quantity' => 'required|integer|min:1|max:9999',
            'description' => 'required|string|max:2000',
        ];
    }
}
