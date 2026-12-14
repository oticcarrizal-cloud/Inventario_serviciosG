<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreToolRequest;
use App\Http\Requests\Inventory\UpdateToolRequest;
use App\Models\Department;
use App\Models\Tool;
use App\Models\ToolCategory;
use App\Models\ToolStatus;
use App\Models\Warehouse;
use App\Services\Inventory\ToolManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ToolController extends Controller
{
    public function index(Request $r)
    {
        $this->authorize('viewAny', Tool::class);

        $tools = Tool::with('category', 'warehouse')
            ->withSum(['loans as out_qty' => fn ($q) => $q->whereNull('returned_at')], 'quantity')
            ->when($r->filled('q'), function ($query) use ($r) {
                $term = '%'.mb_strtolower(trim($r->q)).'%';
                $query->where(function ($s) use ($term) {
                    $s->whereLike('name', $term)
                        ->orWhereLike('code', $term)
                        ->orWhereLike('serial_number', $term);
                });
            })
            ->when($r->filled('status'), function ($query) use ($r) {
                if ($r->status === 'Agotado') {
                    $query->where('status', 'Disponible')->where('quantity', 0);
                } elseif ($r->status === 'Disponible') {
                    $query->where('status', 'Disponible')->where('quantity', '>', 0);
                } else {
                    $query->where('status', $r->status);
                }
            })
            ->when($r->filled('warehouse_id'), fn ($query) => $query->where('warehouse_id', $r->input('warehouse_id')))
            ->when($r->filled('tipo') && in_array($r->tipo, ['material', 'herramienta'], true), fn ($query) => $query->where('asset_type', $r->tipo))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('inventory.tools.index', [
            'tools' => $tools,
        ]);
    }

    public function photo(Tool $tool)
    {
        $this->authorize('view', $tool);
        abort_unless($tool->photo_path && Storage::disk('private')->exists($tool->photo_path), 404);
        $mime = Storage::disk('private')->mimeType($tool->photo_path) ?: match (strtolower(pathinfo($tool->photo_path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };

        return response()->file(Storage::disk('private')->path($tool->photo_path), [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function show(Tool $tool)
    {
        $this->authorize('view', $tool);
        $tool->load('category', 'warehouse');

        return view('inventory.tools.show', [
            'tool' => $tool,
            'activeLoans' => $tool->activeLoans()->latest('issued_at')->get(),
            'history' => $tool->loans()->whereNotNull('returned_at')->latest('returned_at')->take(5)->get(),
            'maintenance' => $tool->maintenanceRecords()->latest('performed_at')->take(5)->get(),
            'departments' => Department::activeNames(),
        ]);
    }

    public function create()
    {
        $this->authorize('create', Tool::class);
        $tool = new Tool(['quantity' => 1, 'minimum_stock' => 0, 'status' => 'Disponible', 'condition' => 'Buen estado']);
        $tool->code = 'AF-'.str_pad((string) ((int) Tool::max('id') + 1), 4, '0', STR_PAD_LEFT);

        return view('inventory.tools.form', $this->formData($tool));
    }

    public function store(StoreToolRequest $r, ToolManager $manager)
    {
        $tool = $manager->create($r->validated(), $r->file('photo'));

        return redirect()->route('inventory.tools.show', $tool)->with('success', 'Herramienta registrada.');
    }

    public function edit(Tool $tool)
    {
        $this->authorize('update', $tool);

        return view('inventory.tools.form', $this->formData($tool));
    }

    public function update(UpdateToolRequest $r, Tool $tool, ToolManager $manager)
    {
        $manager->update($tool, $r->validated(), $r->file('photo'));

        return redirect()->route('inventory.tools.show', $tool)->with('success', 'Cambios guardados.');
    }

    private function formData(Tool $tool): array
    {
        $statuses = ToolStatus::activeNames();
        if ($tool->exists && ! in_array($tool->status, $statuses, true)) {
            $statuses[] = $tool->status;
        }

        return [
            'tool' => $tool,
            'statuses' => $statuses,
            'categories' => ToolCategory::where('active', true)->whereIn('name', ['Materiales de Cuadrilla', 'Herramientas'])->orderBy('name')->get(),
            'warehouses' => Warehouse::where('active', true)->orderBy('name')->get(),
        ];
    }
}
