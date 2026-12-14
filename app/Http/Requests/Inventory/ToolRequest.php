<?php

namespace App\Http\Requests\Inventory;

use App\Models\Tool;
use App\Models\ToolStatus;
use App\Support\IntegerInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

abstract class ToolRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        IntegerInput::normalize($this, ['quantity', 'minimum_stock']);
    }

    public function rules(): array
    {
        $tool = $this->route('tool');
        $tool = $tool instanceof Tool ? $tool : null;
        $statuses = ToolStatus::activeNames();

        if ($tool && ! in_array($tool->status, $statuses, true)) {
            $statuses[] = $tool->status;
        }

        return [
            'code' => ['required', 'string', 'max:60', Rule::unique('tools', 'code')->ignore($tool?->id)],
            'name' => 'required|string|max:180',
            'asset_type' => ['required', Rule::in(['material', 'herramienta'])],
            'category_id' => 'nullable|exists:tool_categories,id',
            'unit' => 'required|string|max:60',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'status' => ['required', Rule::in($statuses)],
            'condition' => ['required', Rule::in(Tool::CONDITIONS)],
            'description' => 'nullable|string|max:2000',
            'quantity' => 'required|integer|min:0',
            'minimum_stock' => 'required|integer|min:0',
            'acquisition_date' => 'nullable|date',
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'El código del activo es obligatorio.',
            'name.required' => 'Selecciona o escribe el nombre del artículo.',
            'asset_type.required' => 'Selecciona el tipo de inventario.',
            'unit.required' => 'Selecciona la presentación o unidad.',
            'status.required' => 'Selecciona el estado del activo.',
            'condition.required' => 'Selecciona la condición física del activo.',
            'quantity.required' => 'Indica la cantidad en almacén.',
            'photo.image' => 'La fotografía debe ser una imagen JPG, PNG o WebP.',
            'photo.uploaded' => 'No se pudo recibir la fotografía. Verifica que pese 10 MB o menos.',
            'photo.max' => 'La fotografía no puede pesar más de 10 MB.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $tool = $this->route('tool');
            $tool = $tool instanceof Tool ? $tool : null;

            if (
                $this->input('status') === 'Dada de baja'
                && $tool?->status !== 'Dada de baja'
                && ! $this->user()?->hasRole('administrador')
            ) {
                $validator->errors()->add('status', 'La baja definitiva solo puede ser registrada por un administrador.');
            }
        }];
    }
}
