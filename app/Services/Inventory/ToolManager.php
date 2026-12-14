<?php

namespace App\Services\Inventory;

use App\Models\AuditLog;
use App\Models\Tool;
use App\Models\ToolCategory;
use App\Models\Warehouse;
use App\Support\RoleNotifications;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ToolManager
{
    public function __construct(private readonly ToolPhotoStorage $photos) {}

    public function create(array $data, ?UploadedFile $photo): Tool
    {
        $this->prepareData($data);
        if ($photo) {
            $data['photo_path'] = $this->photos->store($photo);
        }

        $tool = Tool::create($data);
        AuditLog::record('Alta de activo', $tool->code.' · '.$tool->name);

        return $tool;
    }

    public function update(Tool $tool, array $data, ?UploadedFile $photo): void
    {
        $this->prepareData($data);
        $previousWarehouseId = $tool->warehouse_id;
        $previousStatus = $tool->status;

        if ($photo) {
            $newPath = $this->photos->store($photo);
            if ($tool->photo_path) {
                Storage::disk('private')->delete($tool->photo_path);
            }
            $data['photo_path'] = $newPath;
        }

        $tool->update($data);
        AuditLog::record('Actualización de activo', $tool->code.' · '.$tool->name);

        if ((string) $previousWarehouseId !== (string) $tool->warehouse_id) {
            $from = Warehouse::find($previousWarehouseId)->name ?? 'Sin almacén';
            $to = Warehouse::find($tool->warehouse_id)->name ?? 'Sin almacén';
            RoleNotifications::toRole(
                'asistente',
                'Traslado entre almacenes registrado',
                $tool->name.' ('.$tool->code.') · '.$from.' → '.$to.'.',
                route('inventory.tools.show', $tool)
            );
        }

        if ($previousStatus !== 'En mantenimiento' && $tool->status === 'En mantenimiento') {
            RoleNotifications::toRole(
                'asistente',
                'Activo enviado a mantenimiento',
                $tool->name.' ('.$tool->code.') requiere seguimiento de mantenimiento.',
                route('inventory.tools.show', $tool)
            );
        } elseif ($previousStatus === 'En mantenimiento' && $tool->status === 'Disponible') {
            RoleNotifications::toRole(
                'asistente',
                'Activo nuevamente operativo',
                $tool->name.' ('.$tool->code.') volvió a estar disponible.',
                route('inventory.tools.show', $tool)
            );
        }
    }

    private function prepareData(array &$data): void
    {
        unset($data['photo'], $data['specifications_text']);
        $data['category_id'] = ToolCategory::firstOrCreate(
            ['name' => $data['asset_type'] === 'material' ? 'Materiales de Cuadrilla' : 'Herramientas'],
            ['active' => true]
        )->id;
    }
}
