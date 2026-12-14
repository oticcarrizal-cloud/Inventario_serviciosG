<?php

namespace App\Http\Requests\Inventory;

use App\Models\StockCount;
use App\Support\IntegerInput;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStockCountRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        IntegerInput::normalize($this, ['counted']);
    }

    public function authorize(): bool
    {
        $count = $this->route('count');

        return $count instanceof StockCount && ($this->user()?->can('update', $count) ?? false);
    }

    public function rules(): array
    {
        return [
            'counted' => 'array',
            'counted.*' => 'nullable|integer|min:0|max:100000',
            'notes' => 'nullable|string|max:1500',
        ];
    }
}
