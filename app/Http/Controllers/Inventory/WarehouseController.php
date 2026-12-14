<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Warehouse::class);

        return view('inventory.warehouses.index', [
            'warehouses' => Warehouse::withCount('tools')
                ->when($request->filled('q'), function ($query) use ($request) {
                    $term = '%'.mb_strtolower(trim((string) $request->input('q'))).'%';
                    $query->where(function ($search) use ($term) {
                        $search->whereLike('name', $term)
                            ->orWhereLike('location', $term);
                    });
                })
                ->orderByDesc('active')
                ->orderBy('name')
                ->get(),
        ]);
    }
}
