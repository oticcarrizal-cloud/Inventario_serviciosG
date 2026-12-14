<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\UpdateBudgetRequest;
use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\Department;
use App\Models\MaintenanceRecord;
use App\Models\Tool;
use App\Models\ToolIncident;
use Illuminate\Http\Request;

/** Asignación y seguimiento del presupuesto de reposición y mantenimiento. */
class BudgetController extends Controller
{
    public function index(Request $r)
    {
        $this->authorize('viewAny', Budget::class);
        $year = (int) $r->query('anio', now()->year);
        $rows = Budget::summary($year);

        // Necesidad estimada de reposición: pérdidas/robos/faltantes + equipos dados de baja
        $lossValue = ToolIncident::with('tool')
            ->whereIn('type', ToolIncident::LOSS_TYPES)
            ->whereYear('created_at', $year)
            ->get()
            ->sum(fn ($i) => $i->quantity * (float) $i->tool->asset_value);
        $writeOffValue = (float) Tool::where('status', 'Dada de baja')->sum('asset_value');

        return view('inventory.budgets.index', [
            'year' => $year,
            'rows' => $rows,
            'totalAssigned' => collect($rows)->sum('amount'),
            'totalCommitted' => collect($rows)->sum('committed'),
            'maintenanceCost' => (float) MaintenanceRecord::whereYear('performed_at', $year)->sum('cost'),
            'replacementNeed' => $lossValue + $writeOffValue,
        ]);
    }

    public function update(UpdateBudgetRequest $r)
    {
        $d = $r->validated();

        $valid = Department::pluck('id')->all();
        foreach ($d['amounts'] as $departmentId => $amount) {
            if (! in_array((int) $departmentId, $valid, true)) {
                continue;
            }
            Budget::updateOrCreate(
                ['department_id' => (int) $departmentId, 'year' => (int) $d['year']],
                ['amount' => $amount === null || $amount === '' ? 0 : $amount]
            );
        }

        AuditLog::record('Presupuesto asignado', 'Año '.$d['year']);

        return redirect()->route('inventory.budgets.index', ['anio' => $d['year']])->with('success', 'Presupuesto guardado.');
    }
}
