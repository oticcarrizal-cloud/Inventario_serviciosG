<?php

namespace App\Http\Requests\Inventory;

use App\Models\ToolIncident;
use Illuminate\Foundation\Http\FormRequest;

class ResolveIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $incident = $this->route('incident');

        return $incident instanceof ToolIncident && ($this->user()?->can('resolve', $incident) ?? false);
    }

    public function rules(): array
    {
        return [
            'resolution' => 'required|string|max:1500',
            'adjust_stock' => 'nullable|boolean',
        ];
    }
}
