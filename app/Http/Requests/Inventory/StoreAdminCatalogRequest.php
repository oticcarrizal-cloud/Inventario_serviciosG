<?php

namespace App\Http\Requests\Inventory;

use App\Models\Department;
use App\Models\ToolCategory;
use App\Models\ToolStatus;
use App\Models\Warehouse;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdminCatalogRequest extends FormRequest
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
        if ($type === 'warehouse') {
            return $this->user()?->can('create', Warehouse::class) ?? false;
        }

        return isset(self::CATALOGS[$type]) && ($this->user()?->hasPermission('catalogs.manage') ?? false);
    }

    public function rules(): array
    {
        $type = $this->route('type');
        $model = self::CATALOGS[$type];
        $table = (new $model)->getTable();

        return [
            'name' => ['required', 'string', 'max:120', Rule::unique($table, 'name')],
            'description' => ['nullable', 'string', 'max:500'],
            'location' => ['nullable', 'string', 'max:180'],
        ];
    }
}
