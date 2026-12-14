<?php

namespace App\Services\Reports;

use App\Models\AuditLog;
use App\Models\MaintenanceRecord;
use App\Models\Tool;
use App\Models\ToolIncident;
use App\Models\ToolLoan;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class PdfReportExportService
{
    public function export(Request $r): Response
    {
        $type = $r->query('tipo', 'inventario');

        $generalInventory = [];
        $generalCharts = [];
        $generalDonut = [];
        $generalLineChart = [];
        $generalProcesses = [];
        $generalLists = [];
        if ($type === 'general') {
            $year = (int) $r->query('anio', now()->year);
            $inventoryTools = Tool::with('warehouse')->orderBy('code')->get();
            $loans = ToolLoan::with('tool')->whereYear('issued_at', $year)->latest('issued_at')->get();
            $maintenanceRecords = MaintenanceRecord::with('tool')->whereYear('performed_at', $year)->latest('performed_at')->get();
            $incidents = ToolIncident::with('tool')->whereYear('created_at', $year)->latest()->get();
            $openLoanUnits = (int) ToolLoan::whereNull('returned_at')->sum('quantity');

            $generalInventory = $inventoryTools->map(fn ($tool) => [
                $tool->code, $tool->name, $tool->asset_type, $tool->unit, $tool->quantity, $tool->status, $tool->warehouse?->name,
            ])->all();

            $inventoryByStatus = $inventoryTools->groupBy('status')->map(fn ($items) => (int) $items->sum('quantity'));
            $baseStatuses = ['Disponible', 'En mantenimiento', 'Dada de baja'];
            $generalDonut = collect($baseStatuses)
                ->map(fn ($status) => ['label' => $status, 'value' => $inventoryByStatus->get($status, 0)])
                ->all();
            foreach ($inventoryByStatus as $status => $value) {
                if (! in_array($status, $baseStatuses, true)) {
                    $generalDonut[] = ['label' => $status, 'value' => $value];
                }
            }
            $generalDonut[] = ['label' => 'Prestadas', 'value' => $openLoanUnits];

            $totalUnits = (int) $inventoryTools->sum('quantity') + $openLoanUnits;
            $availableUnits = (int) $inventoryTools->where('status', 'Disponible')->sum('quantity');
            $maintenanceUnits = (int) $inventoryTools->where('status', 'En mantenimiento')->sum('quantity');
            $retiredUnits = (int) $inventoryTools->where('status', 'Dada de baja')->sum('quantity');
            $returnedLoans = $loans->whereNotNull('returned_at')->count();
            $openLoans = $loans->whereNull('returned_at')->count();
            $maintenanceCost = (float) $maintenanceRecords->sum('cost');
            $resolvedIncidents = $incidents->where('status', 'Resuelta')->count();

            $generalProcesses = [
                [
                    'title' => 'Control de inventario',
                    'description' => 'Se consolida cada activo registrado con su código, tipo, cantidad, estado y almacén para conocer la disponibilidad y ubicación de los recursos.',
                    'result' => number_format($inventoryTools->count()).' activos y '.number_format($totalUnits).' unidades contabilizadas: '.number_format($availableUnits).' disponibles, '.number_format($openLoanUnits).' prestadas, '.number_format($maintenanceUnits).' en mantenimiento y '.number_format($retiredUnits).' dadas de baja.',
                ],
                [
                    'title' => 'Préstamos y devoluciones',
                    'description' => "Se registran las salidas por responsable, departamento, cantidad y fecha; al devolver, se cierra el préstamo y se actualizan las existencias. Resultados del año {$year}:",
                    'result' => number_format($loans->count()).' préstamos por '.number_format((int) $loans->sum('quantity')).' unidades; '.$openLoans.' pendientes y '.$returnedLoans.' devueltos.',
                ],
                [
                    'title' => 'Mantenimiento',
                    'description' => "Se documentan los trabajos realizados por activo, departamento, fecha y costo para dar seguimiento a las intervenciones. Resultados del año {$year}:",
                    'result' => number_format($maintenanceRecords->count()).' trabajos registrados, con un costo acumulado de Bs '.number_format($maintenanceCost, 2, ',', '.').'.',
                ],
                [
                    'title' => 'Incidencias',
                    'description' => "Se registran y clasifican las incidencias reportadas, con su activo asociado, cantidad, estado y resolución. Resultados del año {$year}:",
                    'result' => number_format($incidents->count()).' incidencias por '.number_format((int) $incidents->sum('quantity')).' unidades; '.$resolvedIncidents.' resueltas y '.($incidents->count() - $resolvedIncidents).' pendientes de resolución.',
                ],
            ];

            $loansByDepartment = $loans->groupBy(fn ($loan) => $loan->department ?: 'Sin departamento');
            $maintenanceByDepartment = $maintenanceRecords->groupBy(fn ($record) => $record->department ?: 'Sin departamento');
            $incidentsByType = $incidents->groupBy(fn ($incident) => $incident->type ?: 'Sin tipo');

            $generalCharts = [
                [
                    'title' => 'Préstamos por departamento',
                    'measure' => 'préstamos',
                    'items' => $loansByDepartment->map(fn ($items, $label) => [
                        'label' => $label,
                        'value' => $items->count(),
                        'detail' => $items->sum('quantity').' unidades',
                    ])->values()->all(),
                ],
                [
                    'title' => 'Mantenimiento por departamento',
                    'measure' => 'trabajos',
                    'items' => $maintenanceByDepartment->map(fn ($items, $label) => [
                        'label' => $label,
                        'value' => $items->count(),
                        'detail' => $items->count().' registros',
                    ])->values()->all(),
                ],
                [
                    'title' => 'Incidencias por tipo',
                    'measure' => 'incidencias',
                    'items' => $incidentsByType->map(fn ($items, $label) => [
                        'label' => $label,
                        'value' => $items->count(),
                        'detail' => $items->sum('quantity').' unidades reportadas',
                    ])->values()->all(),
                ],
            ];

            $monthLabels = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
            $monthlyCounts = fn ($items, string $dateField) => collect(range(1, 12))
                ->map(fn ($month) => $items->filter(fn ($item) => $item->{$dateField}?->month === $month)->count())
                ->values()
                ->all();
            $generalLineChart = [
                'year' => $year,
                'labels' => $monthLabels,
                'series' => [
                    ['label' => 'Préstamos', 'values' => $monthlyCounts($loans, 'issued_at')],
                    ['label' => 'Mantenimientos', 'values' => $monthlyCounts($maintenanceRecords, 'performed_at')],
                    ['label' => 'Incidencias', 'values' => $monthlyCounts($incidents, 'created_at')],
                ],
            ];

            $generalLists = [
                [
                    'id' => 'general-inventory',
                    'title' => 'Inventario registrado',
                    'headers' => ['Código', 'Nombre', 'Tipo', 'Unidad', 'Cantidad', 'Estado', 'Almacén'],
                    'rows' => $generalInventory,
                ],
                [
                    'id' => 'general-loans',
                    'title' => "Préstamos y devoluciones de {$year}",
                    'headers' => ['Activo', 'Responsable', 'Departamento', 'Cantidad', 'Salida', 'Devolución', 'Condición'],
                    'rows' => $loans->map(fn ($loan) => [
                        $loan->tool?->name, $loan->borrower_name, $loan->department, $loan->quantity,
                        $loan->issued_at->format('d/m/Y H:i'), $loan->returned_at?->format('d/m/Y H:i'),
                        $loan->return_condition,
                    ])->all(),
                ],
                [
                    'id' => 'general-maintenance',
                    'title' => "Mantenimientos de {$year}",
                    'headers' => ['Activo', 'Departamento', 'Fecha', 'Trabajo realizado', 'Costo (Bs)'],
                    'rows' => $maintenanceRecords->map(fn ($record) => [
                        $record->tool?->name, $record->department, $record->performed_at->format('d/m/Y'),
                        $record->description, $record->cost,
                    ])->all(),
                ],
                [
                    'id' => 'general-incidents',
                    'title' => "Incidencias de {$year}",
                    'headers' => ['Fecha', 'Tipo', 'Activo', 'Cantidad', 'Estado', 'Descripción', 'Resolución'],
                    'rows' => $incidents->map(fn ($incident) => [
                        $incident->created_at->format('d/m/Y'), $incident->type, $incident->tool?->name,
                        $incident->quantity, $incident->status, $incident->description, $incident->resolution,
                    ])->all(),
                ],
            ];

            $rows = [];
            $headers = [];
        } else {
            $rows = match ($type) {
                'prestamos' => ToolLoan::with('tool')->latest('issued_at')->get()->map(fn ($x) => [$x->tool?->name, $x->borrower_name, $x->department, $x->quantity, $x->issued_at->format('d/m/Y H:i'), $x->returned_at?->format('d/m/Y H:i')])->all(),
                'mantenimiento' => MaintenanceRecord::with('tool')->latest('performed_at')->get()->map(fn ($x) => [$x->tool?->name, $x->department, $x->performed_at->format('d/m/Y'), $x->description])->all(),
                'perdidas' => ToolIncident::with('tool')->whereIn('type', ToolIncident::LOSS_TYPES)->latest()->get()->map(fn ($x) => [$x->type, $x->tool?->name, $x->quantity, $x->status, $x->description])->all(),
                default => Tool::with('warehouse')->orderBy('code')->get()->map(fn ($x) => [$x->code, $x->name, $x->asset_type, $x->unit, $x->quantity, $x->status, $x->warehouse?->name])->all(),
            };
            $headers = match ($type) {
                'prestamos' => ['Activo', 'Responsable', 'Departamento', 'Cantidad', 'Salida', 'Devolución'],
                'mantenimiento' => ['Activo', 'Departamento', 'Fecha', 'Trabajo realizado'],
                'perdidas' => ['Incidencia', 'Activo', 'Cantidad', 'Estado', 'Descripción'],
                default => ['Código', 'Nombre', 'Tipo', 'Unidad', 'Cantidad', 'Estado', 'Almacén'],
            };
        }
        DB::table('report_exports')->insert([
            'generated_by' => auth()->id(), 'report_type' => $type, 'format' => 'pdf', 'generated_at' => now(),
        ]);
        AuditLog::record('Exportación PDF', $type);

        return response()->view('inventory.reports.print', [
            'type' => $type,
            'rows' => $rows,
            'headers' => $headers,
            'generatedAt' => now(),
            'generalInventory' => $generalInventory,
            'generalCharts' => $generalCharts,
            'generalDonut' => $generalDonut,
            'generalLineChart' => $generalLineChart,
            'generalProcesses' => $generalProcesses,
            'generalLists' => $generalLists,
        ]);
    }
}
