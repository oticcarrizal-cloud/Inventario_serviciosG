<?php

namespace App\Http\Requests\Inventory;

use App\Models\Tool;
use App\Models\ToolLoan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReturnLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $loan = $this->route('loan');

        return $loan instanceof ToolLoan && ($this->user()?->can('receive', $loan) ?? false);
    }

    public function rules(): array
    {
        return [
            'return_condition' => ['required', Rule::in(Tool::CONDITIONS)],
            'return_notes' => 'nullable|string|max:1500',
        ];
    }
}
