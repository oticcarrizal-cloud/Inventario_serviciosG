<?php

namespace App\Http\Requests\Inventory;

use App\Models\Department;
use App\Models\ToolCategory;
use App\Models\ToolStatus;
use App\Models\Warehouse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ToggleAdminCatalogRequest extends FormRequest
{
    private const CATALOGS = [
        'category' => ToolCategory::class,
        'warehouse' => Warehouse::class,
        'department' => Department::class,
        'status' => ToolStatus::class,
    ];

    public function authorize(): bool
    {
        $type = $this->route('type');
        if (! isset(self::CATALOGS[$type])) {
            return false;
        }
        if ($type !== 'warehouse') {
            return $this->user()?->hasPermission('catalogs.manage') ?? false;
        }

        $warehouse = Warehouse::findOrFail($this->route('id'));

        return $this->user()?->can('update', $warehouse) ?? false;
    }

    public function rules(): array
    {
        $type = $this->route('type');
        if ($type !== 'warehouse') {
            return [];
        }

        $warehouse = Warehouse::findOrFail($this->route('id'));
        if (! $warehouse->active || ! $warehouse->tools()->exists()) {
            return [];
        }

        return [
            'destination_warehouse_id' => [
                'required',
                'integer',
                Rule::exists('warehouses', 'id')->where(
                    fn ($query) => $query->where('active', true)->where('id', '<>', $warehouse->id)
                ),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'destination_warehouse_id.required' => 'Selecciona el almacén al que se trasladarán los activos.',
            'destination_warehouse_id.exists' => 'El almacén de destino debe estar activo y ser distinto al que se deshabilita.',
        ];
    }
}
