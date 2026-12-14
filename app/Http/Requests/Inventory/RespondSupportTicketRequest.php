<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class RespondSupportTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('administrador') ?? false;
    }

    public function rules(): array
    {
        return [
            'response' => ['required', 'string', 'max:3000'],
            'status' => ['required', 'in:En proceso,Resuelto'],
        ];
    }
}
