<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\CompleteMaintenanceRequest;
use App\Models\AuditLog;
use App\Models\MaintenanceRecord;
use App\Models\Tool;
use App\Support\RoleNotifications;
use Illuminate\Validation\ValidationException;

class MaintenanceController extends Controller
{
    /** Cierra un mantenimiento y devuelve el activo a "Disponible". */
    public function store(CompleteMaintenanceRequest $r, Tool $tool)
    {
        $d = $r->validated();

        if ($tool->status !== 'En mantenimiento') {
            throw ValidationException::withMessages(['description' => 'Esta herramienta no está en mantenimiento.']);
        }

        MaintenanceRecord::create([
            'tool_id' => $tool->id,
            'department' => null,
            'cost' => 0,
            'description' => $d['description'],
            'performed_at' => now()->toDateString(),
            'registered_by' => auth()->id(),
        ]);

        $tool->update([
            'status' => 'Disponible',
            'condition' => 'Buen estado',
            'next_maintenance' => $d['next_maintenance'] ?? now()->addMonths(6)->toDateString(),
        ]);

        AuditLog::record('Mantenimiento finalizado', $tool->code);
        $body = $tool->name.' ('.$tool->code.') · '.now()->format('d/m/Y H:i').'. '.$d['description'];
        RoleNotifications::toRole('asistente', 'Activo nuevamente operativo', $body, route('inventory.tools.show', $tool));
        RoleNotifications::toRole('administrador', 'Mantenimiento registrado', $body, route('inventory.tools.show', $tool));
        RoleNotifications::toRole('director', 'Mantenimiento registrado', $body, route('inventory.tools.show', $tool));

        return redirect()->route('inventory.tools.show', $tool)->with('success', 'Mantenimiento registrado. La herramienta vuelve a estar disponible.');
    }
}
