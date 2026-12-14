<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\ResolveIncidentRequest;
use App\Http\Requests\Inventory\StoreIncidentRequest;
use App\Models\AuditLog;
use App\Models\Tool;
use App\Models\ToolIncident;
use App\Support\InventoryMovement;
use App\Support\RoleNotifications;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IncidentController extends Controller
{
    public function index(Request $r)
    {
        $this->authorize('viewAny', ToolIncident::class);
        $view = $r->query('ver', 'pendientes');

        $incidents = ToolIncident::with('tool', 'reporter', 'resolver')
            ->when($view === 'pendientes', fn ($q) => $q->where('status', 'Pendiente'))
            ->when($view === 'resueltas', fn ($q) => $q->where('status', 'Resuelta'))
            ->when($view === 'todas', fn ($q) => $q)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('inventory.incidents.index', [
            'incidents' => $incidents,
            'view' => $view,
            'tools' => Tool::orderBy('name')->get(['id', 'code', 'name']),
            'types' => ToolIncident::TYPES,
            'pendingCount' => ToolIncident::where('status', 'Pendiente')->count(),
            'resolvedCount' => ToolIncident::where('status', 'Resuelta')->count(),
        ]);
    }

    public function store(StoreIncidentRequest $r)
    {
        $d = $r->validated();

        $incident = ToolIncident::create($d + ['reported_by' => auth()->id()]);
        AuditLog::record('Incidencia reportada', $incident->type.($incident->tool_id ? ' · '.$incident->tool?->code : ''));
        $incidentBody = $incident->type.($incident->tool?->name ? ' · '.$incident->tool->name : '').': '.mb_substr($incident->description, 0, 160);
        $incidentUrl = $incident->tool_id
            ? route('inventory.tools.show', $incident->tool_id)
            : route('inventory.incidents.index');
        if (in_array($incident->type, ['Pérdida', 'Robo', 'Avería', 'Faltante'], true)) {
            if ($incident->tool?->asset_value) {
                $incidentBody .= ' · Valor registrado: '.$incident->tool->asset_value.'.';
            }
            $title = 'Incidencia relevante: '.$incident->type;
            RoleNotifications::toRole('asistente', $title, $incidentBody, $incidentUrl);
            RoleNotifications::toRole('administrador', $title, $incidentBody, $incidentUrl, auth()->id());
            RoleNotifications::toRole('director', $title, $incidentBody, $incidentUrl, auth()->id());
        } else {
            RoleNotifications::toRole('administrador', 'Nueva incidencia pendiente', $incidentBody, $incidentUrl, auth()->id());
            RoleNotifications::operationalEvent('Incidencia operativa reportada', $incidentBody, route('inventory.incidents.index'));
        }

        return redirect()->route('inventory.incidents.index')->with('success', 'Incidencia reportada.');
    }

    /** El personal de inventario cierra incidencias y, si corresponde, ajusta existencias. */
    public function resolve(ResolveIncidentRequest $r, ToolIncident $incident)
    {
        $d = $r->validated();

        if ($incident->status === 'Resuelta') {
            return back()->withErrors(['resolution' => 'Esta incidencia ya estaba resuelta.']);
        }

        DB::transaction(function () use ($incident, $d, $r) {
            $adjusted = '';
            if ($r->boolean('adjust_stock') && $incident->tool_id && in_array($incident->type, ToolIncident::LOSS_TYPES, true)) {
                $tool = Tool::lockForUpdate()->find($incident->tool_id);
                if ($tool) {
                    $remove = min($incident->quantity, $tool->quantity);
                    $before = (int) $tool->quantity;
                    $tool->decrement('quantity', $remove);
                    $tool->refresh();
                    if ($remove > 0) {
                        InventoryMovement::record($tool, 'ajuste_por_perdida', $remove, $before, (int) $tool->quantity, 'tool_incident', $incident->id, 'Ajuste por incidencia: '.$incident->type);
                    }
                    $adjusted = " · inventario ajustado -{$remove}";
                }
            }

            $incident->update([
                'status' => 'Resuelta',
                'resolution' => $d['resolution'],
                'resolved_by' => auth()->id(),
                'resolved_at' => now(),
            ]);

            AuditLog::record('Incidencia resuelta', $incident->type.' #'.$incident->id.$adjusted);
        });
        $resolutionBody = 'La incidencia #'.$incident->id.' fue resuelta. '.$d['resolution'];
        RoleNotifications::toRole('asistente', 'Estado de incidencia actualizado', $resolutionBody, route('inventory.incidents.index'), $incident->reported_by);
        if ($incident->reported_by) {
            RoleNotifications::toUser((int) $incident->reported_by, 'Incidencia resuelta', $resolutionBody, route('inventory.incidents.index'));
        }

        return back()->with('success', 'Incidencia marcada como resuelta.');
    }
}
