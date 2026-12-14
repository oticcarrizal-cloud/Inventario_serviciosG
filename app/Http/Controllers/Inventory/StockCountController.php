<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreStockCountRequest;
use App\Http\Requests\Inventory\UpdateStockCountRequest;
use App\Models\StockCount;
use App\Models\Warehouse;
use App\Services\Inventory\StockCountService;

/** Toma de inventario físico: se compara lo contado contra lo registrado en el sistema. */
class StockCountController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', StockCount::class);

        return view('inventory.counts.index', [
            'counts' => StockCount::with('warehouse', 'starter')->withCount('items')->latest()->paginate(10),
            'warehouses' => Warehouse::where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(StoreStockCountRequest $request, StockCountService $service)
    {
        $result = $service->start((int) $request->validated('warehouse_id'), (int) $request->user()->id);

        if (! $result['created']) {
            return redirect()->route('inventory.counts.show', $result['count'])
                ->with('success', 'Ya había un conteo en curso para este almacén.');
        }

        return redirect()->route('inventory.counts.show', $result['count']);
    }

    public function show(StockCount $count)
    {
        $this->authorize('view', $count);
        $count->load('warehouse', 'starter');

        return view('inventory.counts.show', [
            'count' => $count,
            'items' => $count->items()
                ->join('tools', 'stock_count_items.tool_id', '=', 'tools.id')
                ->select('stock_count_items.*')
                ->with('tool')
                ->orderBy('tools.name')
                ->paginate(20),
        ]);
    }

    public function update(UpdateStockCountRequest $request, StockCount $count, StockCountService $service)
    {
        $this->authorize('update', $count);
        $closing = $request->input('action') === 'close';
        $service->update(
            $count,
            $request->validated(),
            $closing,
            (int) $request->user()->id
        );

        $page = max(1, $request->integer('page', 1));
        $routeParameters = ['count' => $count];
        if ($page > 1) {
            $routeParameters['page'] = $page;
        }

        return redirect()->route('inventory.counts.show', $routeParameters)
            ->with('success', $closing ? 'Conteo cerrado. Los faltantes se enviaron como incidencias.' : 'Avance guardado.');
    }
}
