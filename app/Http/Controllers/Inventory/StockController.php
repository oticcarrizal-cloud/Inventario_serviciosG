<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreStockEntryRequest;
use App\Models\AuditLog;
use App\Models\Tool;
use App\Support\InventoryMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Ingreso y actualización de existencias. */
class StockController extends Controller
{
    public function index(Request $r)
    {
        $this->authorize('viewAny', Tool::class);

        return view('inventory.stock.index', [
            'tools' => Tool::where('status', '!=', 'Dada de baja')->orderBy('name')->get(['id', 'code', 'name', 'quantity']),
            'lowStock' => Tool::with('warehouse')
                ->where('minimum_stock', '>', 0)
                ->whereColumn('quantity', '<=', 'minimum_stock')
                ->where('status', '!=', 'Dada de baja')
                ->orderBy('quantity')
                ->take(8)
                ->get(),
            'recent' => AuditLog::with('user')->where('action', 'Entrada de inventario')->latest('created_at')->take(8)->get(),
            'preselect' => (int) $r->query('tool'),
        ]);
    }

    public function store(StoreStockEntryRequest $r)
    {
        $d = $r->validated();

        DB::transaction(function () use ($d) {
            $tool = Tool::lockForUpdate()->findOrFail($d['tool_id']);
            $before = (int) $tool->quantity;
            $detail = $tool->code.' +'.$d['quantity'];
            $tool->increment('quantity', $d['quantity']);
            $tool->refresh();
            InventoryMovement::record($tool, 'ingreso_stock', (int) $d['quantity'], $before, (int) $tool->quantity, 'stock_entry', null, 'Ingreso manual de existencias');
            AuditLog::record('Entrada de inventario', $detail);
        });

        return redirect()->route('inventory.stock.index')->with('success', 'Entrada de stock registrada.');
    }
}
