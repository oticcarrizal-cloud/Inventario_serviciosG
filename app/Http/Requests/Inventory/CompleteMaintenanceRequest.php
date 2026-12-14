<?php

namespace App\Http\Requests\Inventory;

use App\Models\MaintenanceRecord;
use Illuminate\Foundation\Http\FormRequest;

class CompleteMaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', MaintenanceRecord::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:1500'],
            'next_maintenance' => ['nullable', 'date', 'after:today'],
        ];
    }

    public function messages(): array
    {
        return ['next_maintenance.after' => 'La próxima revisión debe ser posterior a hoy.'];
    }
}
