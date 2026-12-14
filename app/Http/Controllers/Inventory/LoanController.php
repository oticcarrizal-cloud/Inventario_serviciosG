<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\ReturnLoanRequest;
use App\Http\Requests\Inventory\StoreLoanRequest;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Tool;
use App\Models\ToolLoan;
use App\Support\InventoryMovement;
use App\Support\RoleNotifications;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoanController extends Controller
{
    public function index(Request $r)
    {
        $this->authorize('viewAny', ToolLoan::class);
        $view = $r->query('ver', 'activos');

        $loans = ToolLoan::with('tool')
            ->when($r->filled('q'), function ($query) use ($r) {
                $term = '%'.mb_strtolower(trim((string) $r->query('q'))).'%';
                $query->where(function ($search) use ($term) {
                    $search->whereLike('borrower_name', $term)
                        ->orWhereLike('borrower_id_number', $term)
                        ->orWhereLike('department', $term)
                        ->orWhereHas('tool', function ($tool) use ($term) {
                            $tool->whereLike('name', $term)
                                ->orWhereLike('code', $term);
                        });
                });
            })
            ->when($view === 'activos', fn ($q) => $q->whereNull('returned_at'))
            ->when($view === 'historial', fn ($q) => $q->whereNotNull('returned_at'))
            ->latest('issued_at')
            ->paginate(15)
            ->withQueryString();

        return view('inventory.loans.index', [
            'loans' => $loans,
            'view' => $view,
            'tools' => Tool::where('status', 'Disponible')->where('quantity', '>', 0)->orderBy('name')->get(),
            'departments' => Department::activeNames(),
            'conditions' => Tool::CONDITIONS,
        ]);
    }

    public function store(StoreLoanRequest $r)
    {
        $d = $r->validated();

        $tool = Tool::findOrFail($d['tool_id']);

        DB::transaction(function () use ($d, $tool) {
            $updated = Tool::whereKey($tool->id)
                ->where('status', 'Disponible')
                ->where('quantity', '>=', $d['quantity'])
                ->decrement('quantity', $d['quantity']);

            if ($updated !== 1) {
                $currentTool = Tool::findOrFail($tool->id);

                if ($currentTool->status !== 'Disponible') {
                    throw ValidationException::withMessages(['tool_id' => 'Esta herramienta no está disponible para préstamo.']);
                }

                throw ValidationException::withMessages(['quantity' => "Solo hay {$currentTool->quantity} unidad(es) disponible(s)."]);
            }

            $loan = ToolLoan::create($d + [
                'issued_at' => now(),
                'issued_by' => auth()->id(),
            ]);
            $tool->refresh();
            InventoryMovement::record($tool, 'prestamo_salida', (int) $d['quantity'], (int) $tool->quantity + (int) $d['quantity'], (int) $tool->quantity, 'tool_loan', $loan->id, 'Préstamo a '.$d['borrower_name']);

            AuditLog::record('Préstamo', $tool->code.' · '.$d['quantity'].' und. a '.$d['borrower_name'].' ('.$d['department'].')');
        });
        RoleNotifications::operationalEvent('Nuevo préstamo registrado', $tool->name.' · '.$d['quantity'].' unidad(es) prestadas a '.$d['borrower_name'].'.', route('inventory.loans.index'));

        return redirect()->route('inventory.loans.index')->with('success', 'Préstamo registrado.');
    }

    public function return(ReturnLoanRequest $r, ToolLoan $loan)
    {
        $d = $r->validated();

        DB::transaction(function () use ($loan, $d) {
            $updated = ToolLoan::whereKey($loan->id)
                ->whereNull('returned_at')
                ->update($d + [
                    'returned_at' => now(),
                    'received_by' => auth()->id(),
                ]);

            if ($updated !== 1) {
                throw ValidationException::withMessages(['return_condition' => 'Este préstamo ya fue devuelto.']);
            }

            $tool = Tool::findOrFail($loan->tool_id);
            $before = (int) $tool->quantity;
            $tool->increment('quantity', $loan->quantity);
            $tool->refresh();
            InventoryMovement::record($tool, 'prestamo_devolucion', (int) $loan->quantity, $before, (int) $tool->quantity, 'tool_loan', $loan->id, 'Devolución del préstamo');

            // Inspección: si vuelve con daños, el activo pasa a mantenimiento
            if ($d['return_condition'] !== 'Buen estado') {
                $tool->update([
                    'condition' => $d['return_condition'],
                    'status' => 'En mantenimiento',
                ]);
            }

            AuditLog::record('Devolución', $tool->code.' · '.$d['return_condition'].' · de '.$loan->borrower_name);
        });
        if ($d['return_condition'] !== 'Buen estado') {
            $notice = $loan->tool->name;
            $body = $notice.' regresó con condición: '.$d['return_condition'].' (préstamo #'.$loan->id.', '.$loan->borrower_name.').';
            if (filled($d['return_notes'] ?? null)) {
                $body .= ' Observaciones: '.$d['return_notes'];
            }
            RoleNotifications::toRole('asistente', 'Devolución con novedades', $body, route('inventory.tools.show', $loan->tool_id));
            RoleNotifications::toRole('administrador', 'Devolución con novedades', $body, route('inventory.tools.show', $loan->tool_id));
            RoleNotifications::toRole('director', 'Devolución con novedades', $body, route('inventory.tools.show', $loan->tool_id));
        } else {
            $body = $loan->tool->name.' · '.$loan->quantity.' unidad(es) recibidas de '
                .$loan->borrower_name.' el '.now()->format('d/m/Y H:i').'.';
            RoleNotifications::toRole('asistente', 'Recepción de préstamo confirmada', $body, route('inventory.loans.index', ['ver' => 'historial']));
        }

        return redirect()->back()->with('success', 'Devolución e inspección registradas.');
    }
}
