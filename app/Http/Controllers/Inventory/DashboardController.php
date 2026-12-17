<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\MaintenanceRecord;
use App\Models\Role;
use App\Models\Tool;
use App\Models\ToolIncident;
use App\Models\ToolLoan;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $user = auth()->user();

        $inventory = Tool::where('status', '!=', 'Dada de baja')
            ->selectRaw('COALESCE(SUM(quantity), 0) as in_stock')
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'Disponible' THEN quantity ELSE 0 END), 0) as available")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'En mantenimiento' THEN quantity ELSE 0 END), 0) as maintenance")
            ->first();
        $inStock = (int) $inventory->getAttribute('in_stock');
        $out = (int) ToolLoan::whereNull('returned_at')->sum('quantity');

        $stats = [
            'total' => $inStock + $out,
            'available' => (int) $inventory->getAttribute('available'),
            'maintenance' => (int) $inventory->getAttribute('maintenance'),
            'loaned' => $out,
            'incidents' => ToolIncident::where('status', 'Pendiente')->count(),
        ];

        $dueMaintenance = Tool::with('warehouse')
            ->where('status', '!=', 'Dada de baja')
            ->whereNotNull('next_maintenance')
            ->whereDate('next_maintenance', '<=', now()->addDays(30))
            ->orderBy('next_maintenance')
            ->take(5)
            ->get();

        $data = compact('stats', 'dueMaintenance');

        if ($user->hasPermission('dashboard.admin')) {
            $files = Storage::disk('private')->files('backups');
            $lastBackup = $files ? Storage::disk('private')->lastModified(collect($files)->sort()->last()) : null;
            $data += [
                'activeUsers' => User::where('is_active', true)->count(),
                'recentLogs' => AuditLog::with('user')->latest('created_at')->take(5)->get(),
                'lastBackup' => $lastBackup ? Carbon::createFromTimestamp($lastBackup) : null,
                'adminMetrics' => [
                    'roles' => Role::withCount(['users' => fn ($query) => $query->where('is_active', true)])->orderBy('name')->get(),
                    'ticketsOpen' => DB::table('support_tickets')->whereIn('status', ['Abierto', 'En proceso'])->count(),
                    'ticketsTotal' => DB::table('support_tickets')->count(),
                    'tables' => (DB::getDriverName() === 'sqlite' ? count(DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'")) : count(DB::select('SELECT tablename FROM pg_tables WHERE schemaname = current_schema()'))),
                ],
            ];
        }

        if ($user->hasPermission('dashboard.director')) {
            $budget = Budget::summary((int) now()->year);
            $data += [
                'budgetAssigned' => collect($budget)->sum('amount'),
                'budgetCommitted' => collect($budget)->sum('committed'),
                'maintenanceCost' => (float) MaintenanceRecord::whereYear('performed_at', now()->year)->sum('cost'),
            ];
        }

        if ($user->hasPermission('dashboard.assistant')) {
            $data += [
                'activeLoans' => ToolLoan::with('tool')->whereNull('returned_at')->latest('issued_at')->take(4)->get(),
                'lowStock' => Tool::whereColumn('quantity', '<=', 'minimum_stock')->where('minimum_stock', '>', 0)->where('status', '!=', 'Dada de baja')->count(),
            ];
        }

        return view('inventory.dashboard', $data);
    }

    /** Pantalla "Más" del celular. */
    public function more()
    {
        return view('inventory.more');
    }
}
