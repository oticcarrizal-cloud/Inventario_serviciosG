<?php

namespace App\Actions;

use App\Http\Requests\Inventory\StoreAdminCatalogRequest;
use App\Http\Requests\Inventory\ToggleAdminCatalogRequest;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\ToolCategory;
use App\Models\ToolStatus;
use App\Models\Warehouse;
use App\Support\AdminAlerts;
use App\Support\RoleNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminCatalogActions
{
    private const CATALOGS = [
        'category' => ToolCategory::class,
        'warehouse' => Warehouse::class,
        'department' => Department::class,
        'status' => ToolStatus::class,
    ];

    public function store(StoreAdminCatalogRequest $request, string $type)
    {
        $model = self::CATALOGS[$type];
        $data = $request->validated();

        $values = ['name' => trim($data['name'])];
        if ($type === 'category') {
            $values['description'] = $data['description'] ?? null;
        }
        if ($type === 'warehouse') {
            $values['location'] = $data['location'] ?? null;
        }

        $model::create($values);
        AuditLog::record('Configuración: alta de '.$this->label($type), $values['name']);
        AdminAlerts::notify(
            'Cambio de configuración registrado',
            'Se agregó '.$this->label($type).': '.$values['name'].'.',
            route('inventory.admin.audit'),
            auth()->id()
        );

        return back()->with('success', 'Elemento agregado.');
    }

    public function toggle(ToggleAdminCatalogRequest $request, string $type, int $id)
    {
        $item = (self::CATALOGS[$type])::findOrFail($id);

        if ($type === 'status' && $item->is_system) {
            throw ValidationException::withMessages(['name' => 'Los estados base del sistema no se pueden deshabilitar.']);
        }

        $destinationName = null;
        $movedCount = 0;
        if ($type === 'warehouse') {
            DB::transaction(function () use ($request, $id, &$item, &$destinationName, &$movedCount) {
                $item = Warehouse::whereKey($id)->lockForUpdate()->firstOrFail();

                if ($item->active && $item->tools()->exists()) {
                    $destination = Warehouse::whereKey($request->validated('destination_warehouse_id'))
                        ->where('active', true)
                        ->where('id', '<>', $item->id)
                        ->lockForUpdate()
                        ->first();

                    if (! $destination) {
                        throw ValidationException::withMessages([
                            'destination_warehouse_id' => 'El almacén de destino ya no está disponible. Selecciona otro.',
                        ]);
                    }

                    $movedCount = $item->tools()->update(['warehouse_id' => $destination->id]);
                    $destinationName = $destination->name;
                }

                $item->update(['active' => ! $item->active]);
                AuditLog::record('Configuración: '.($item->active ? 'activó' : 'deshabilitó').' almacén', $item->name);
            });
        } else {
            $item->update(['active' => ! $item->active]);
            AuditLog::record('Configuración: '.($item->active ? 'activó' : 'deshabilitó').' '.$this->label($type), $item->name);
        }

        if ($type === 'warehouse' && $destinationName) {
            $transferBody = $movedCount.' activo(s) trasladado(s) de '.$item->name.' a '.$destinationName
                .' al deshabilitar el almacén.';
            RoleNotifications::toRole('asistente', 'Traslado masivo de activos registrado', $transferBody, route('inventory.tools.index'));
            AdminAlerts::notify(
                'Traslado masivo de activos',
                $transferBody,
                route('inventory.admin.audit'),
                auth()->id()
            );
        } else {
            AdminAlerts::notify(
                'Cambio de configuración registrado',
                'Se '.($item->active ? 'activó ' : 'deshabilitó ').$this->label($type).': '.$item->name.'.',
                route('inventory.admin.audit'),
                auth()->id()
            );
        }

        $message = $type === 'warehouse'
            ? ($item->active
                ? 'Almacén activado.'
                : 'Almacén deshabilitado. Ya no aparecerá al registrar nuevos datos.')
            : ($item->active
                ? 'Elemento activado.'
                : 'Elemento deshabilitado. Ya no aparecerá al registrar nuevos datos.');
        if ($type === 'warehouse' && $destinationName) {
            $message .= ' Los activos se trasladaron a '.$destinationName.'.';
        }

        return back()->with('success', $message);
    }

    private function label(string $type): string
    {
        return ['category' => 'categoría', 'warehouse' => 'almacén', 'department' => 'departamento', 'status' => 'estado'][$type] ?? $type;
    }
}
