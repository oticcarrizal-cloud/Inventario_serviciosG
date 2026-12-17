<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Tool;
use App\Models\ToolLoan;
use App\Services\Reports\ReportExportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** Reportes consolidados y KPIs para la dirección. */
class ReportController extends Controller
{
    /** Días a partir de los cuales un préstamo abierto se considera "sin devolver". */
    public const OVERDUE_DAYS = 7;

    public function index(Request $r)
    {
        if (auth()->user()->hasPermission('reports.full')) {
            return view('inventory.reports.admin-index', [
                'reports' => DB::table('report_exports')
                    ->join('users', 'users.id', '=', 'report_exports.generated_by')
                    ->whereIn('users.role', Role::whereHas('permissions', fn ($query) => $query->where('slug', 'reports.view'))
                        ->whereDoesntHave('permissions', fn ($query) => $query->where('slug', 'reports.full'))
                        ->select('slug'))
                    ->select('report_exports.*', 'users.name as director_name')
                    ->latest('generated_at')->paginate(20),
            ]);
        }

        $year = (int) $r->query('anio', now()->year);

        $inventory = Tool::where('status', '!=', 'Dada de baja')
            ->selectRaw('COALESCE(SUM(quantity), 0) as in_stock')
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'Disponible' THEN quantity ELSE 0 END), 0) as available")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'En mantenimiento' THEN quantity ELSE 0 END), 0) as maintenance")
            ->first();
        $inStock = (int) $inventory->getAttribute('in_stock');
        $out = (int) ToolLoan::whereNull('returned_at')->sum('quantity');
        $available = (int) $inventory->getAttribute('available');

        $kpis = [
            'total' => $inStock + $out,
            'available' => $available,
            'loaned' => $out,
            'maintenance' => (int) $inventory->getAttribute('maintenance'),
            'availability' => ($inStock + $out) > 0 ? round(100 * $available / ($inStock + $out)) : 0,
        ];

        $usage = ToolLoan::selectRaw('department, COUNT(*) as loans, SUM(quantity) as units, SUM(CASE WHEN returned_at IS NULL THEN 1 ELSE 0 END) as open_loans')
            ->whereYear('issued_at', $year)
            ->groupBy('department')
            ->orderByDesc('loans')
            ->get();

        $overdue = ToolLoan::with('tool')
            ->whereNull('returned_at')
            ->where('issued_at', '<=', now()->subDays(self::OVERDUE_DAYS))
            ->orderBy('issued_at')
            ->get();

        return view('inventory.reports.index', [
            'year' => $year,
            'kpis' => $kpis,
            'usage' => $usage,
            'overdue' => $overdue,
            'overdueDays' => self::OVERDUE_DAYS,
        ]);
    }

    public function export(Request $r, ReportExportService $exporter): Response
    {
        return $exporter->export($r);
    }
}
