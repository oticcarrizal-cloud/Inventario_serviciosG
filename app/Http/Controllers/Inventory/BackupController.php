<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Tool;
use App\Support\AdminAlerts;
use App\Support\InventoryBackup;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Copias de seguridad de los datos de inventario y revisión de integridad. */
class BackupController extends Controller
{
    private const DIR = 'backups';

    private const FILE = '/^respaldo-\d{8}-\d{6}\.json$/';

    /** Tablas incluidas, en orden de dependencias (también lo usa `php artisan inventory:restore`). */
    public const TABLES = [
        'tool_categories', 'warehouses', 'departments', 'tool_statuses', 'tools', 'inventory_movements', 'tool_loans',
        'tool_incidents', 'budgets', 'maintenance_records',
        'stock_counts', 'stock_count_items',
        'external_attentions', 'external_attention_items', 'local_works', 'local_work_items',
        'support_tickets', 'report_exports', 'audit_logs',
    ];

    public function index()
    {
        $disk = Storage::disk('private');
        $backups = collect($disk->files(self::DIR))
            ->filter(fn ($f) => preg_match(self::FILE, basename($f)))
            ->map(fn ($f) => [
                'name' => basename($f),
                'size' => $disk->size($f),
                'date' => Carbon::createFromTimestamp($disk->lastModified($f)),
            ])
            ->sortByDesc('name')
            ->values();

        $issues = $this->issues();
        $criticalIssues = collect($issues)->where('title', 'Baja con préstamos abiertos')->count();
        $healthStatus = $criticalIssues > 0 ? 'critical' : (count($issues) > 0 ? 'warning' : 'ok');

        return view('inventory.backups.index', [
            'backups' => $backups,
            'issues' => $issues,
            'healthStatus' => $healthStatus,
            'criticalIssues' => $criticalIssues,
        ]);
    }

    public function create()
    {
        try {
            $name = InventoryBackup::create(self::TABLES, auth()->user()->email);
        } catch (Throwable $exception) {
            Log::error('Falló la creación manual de un respaldo.', [
                'exception' => $exception::class,
                'user_id' => auth()->id(),
            ]);
            AdminAlerts::notify(
                'Falló la creación de un respaldo',
                'No se pudo completar la copia manual. Revisa los registros técnicos del sistema.',
                route('inventory.backups.index')
            );

            throw $exception;
        }

        AuditLog::record('Respaldo creado', $name);
        AdminAlerts::notify(
            'Respaldo creado correctamente',
            $name.' · copia manual creada el '.now()->format('d/m/Y H:i').'.',
            route('inventory.backups.index'),
            auth()->id()
        );

        return back()->with('success', 'Respaldo creado: '.$name);
    }

    public function download(string $file)
    {
        abort_unless(preg_match(self::FILE, $file) && Storage::disk('private')->exists(self::DIR.'/'.$file), 404);
        AuditLog::record('Respaldo descargado', $file);

        return Storage::disk('private')->download(self::DIR.'/'.$file);
    }

    public function destroy(string $file)
    {
        abort_unless(preg_match(self::FILE, $file) && Storage::disk('private')->exists(self::DIR.'/'.$file), 404);
        if (! Storage::disk('private')->delete(self::DIR.'/'.$file)) {
            AdminAlerts::notify(
                'Falló la eliminación de un respaldo',
                'No se pudo eliminar '.$file.'. Revisa los permisos y registros técnicos.',
                route('inventory.backups.index')
            );
            abort(500, 'No se pudo eliminar el respaldo.');
        }
        AuditLog::record('Respaldo eliminado', $file);
        AdminAlerts::notify(
            'Respaldo eliminado',
            $file.' fue eliminado por '.auth()->user()->username.'.',
            route('inventory.backups.index'),
            auth()->id()
        );

        return back()->with('success', 'Respaldo eliminado.');
    }

    /** Detecta datos incompletos o inconsistentes para corregirlos. */
    private function issues(): array
    {
        $issues = [];
        $add = function (string $title, $tools, string $hint) use (&$issues) {
            foreach ($tools->take(10) as $tool) {
                $issues[] = ['title' => $title, 'tool' => $tool, 'hint' => $hint];
            }
        };

        $add('Sin categoría', Tool::whereNull('category_id')->where('status', '!=', 'Dada de baja')->get(), 'Asigna una categoría para que aparezca en los reportes.');
        $add('Sin almacén', Tool::whereNull('warehouse_id')->where('status', '!=', 'Dada de baja')->get(), 'Indica dónde se guarda para poder incluirla en el conteo físico.');
        $add('Sin valor referencial', Tool::where('asset_value', '<=', 0)->where('status', '!=', 'Dada de baja')->get(), 'Sin valor no se puede estimar la reposición ni el valor del inventario.');
        $add('Mantenimiento vencido', Tool::where('status', '!=', 'Dada de baja')->whereNotNull('next_maintenance')->whereDate('next_maintenance', '<', now())->get(), 'La fecha de revisión ya pasó.');
        $add('Baja con préstamos abiertos', Tool::where('status', 'Dada de baja')->whereHas('activeLoans')->get(), 'Una herramienta dada de baja todavía figura prestada.');

        return $issues;
    }
}
