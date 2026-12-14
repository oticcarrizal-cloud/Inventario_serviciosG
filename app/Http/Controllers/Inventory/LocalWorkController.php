<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\CompleteLocalWorkRequest;
use App\Http\Requests\Inventory\StoreLocalWorkRequest;
use App\Models\LocalWork;
use App\Models\Tool;
use App\Services\Inventory\LocalWorkService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LocalWorkController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', LocalWork::class);

        $works = DB::table('local_works')
            ->leftJoin('users', 'users.id', '=', 'local_works.created_by')
            ->select('local_works.*', 'users.name as creator_name', 'users.surname as creator_surname')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.mb_strtolower(trim((string) $request->query('q'))).'%';
                $query->where(function ($search) use ($term) {
                    $search->whereLike('local_works.work_name', $term)
                        ->orWhereLike('local_works.description', $term)
                        ->orWhereLike('users.name', $term)
                        ->orWhereLike('users.surname', $term);
                });
            })
            ->latest('local_works.started_at')
            ->paginate(15)
            ->withQueryString();

        return view('inventory.local-works.index', compact('works'));
    }

    public function create()
    {
        $this->authorize('create', LocalWork::class);
        $tools = $this->availableTools();

        return view('inventory.local-works.create', compact('tools'));
    }

    public function store(StoreLocalWorkRequest $request, LocalWorkService $service)
    {
        $data = $request->validated();
        $id = $service->create($data, (int) $request->user()->id);

        return redirect()->route('inventory.local-works.show', $id)
            ->with('success', 'Trabajo local registrado; se descontaron las existencias entregadas.');
    }

    public function show(int $id)
    {
        $this->authorize('view', LocalWork::findOrFail($id));
        $work = $this->workQuery()->where('local_works.id', $id)->firstOrFail();
        $items = $this->workItems($id);

        return view('inventory.local-works.show', compact('work', 'items'));
    }

    public function completionForm(int $id)
    {
        $work = DB::table('local_works')->where('id', $id)->firstOrFail();
        if ($work->status !== 'En curso') {
            return redirect()->route('inventory.local-works.show', $id)
                ->with('success', 'Este trabajo ya fue culminado.');
        }

        $this->authorize('complete', LocalWork::findOrFail($id));
        $items = $this->workItems($id);

        return view('inventory.local-works.complete', compact('work', 'items'));
    }

    public function complete(CompleteLocalWorkRequest $request, int $id, LocalWorkService $service)
    {
        $this->authorize('complete', LocalWork::findOrFail($id));
        $data = $request->validated();
        $service->complete($id, $data);

        return redirect()->route('inventory.local-works.show', $id)
            ->with('success', 'Trabajo local culminado y cantidades verificadas.');
    }

    private function availableTools()
    {
        return Tool::where('status', 'Disponible')
            ->where('quantity', '>', 0)
            ->whereIn('asset_type', ['herramienta', 'material'])
            ->orderBy('asset_type')
            ->orderBy('name')
            ->get();
    }

    private function workQuery()
    {
        return DB::table('local_works')
            ->leftJoin('users', 'users.id', '=', 'local_works.created_by')
            ->select('local_works.*', 'users.name as creator_name', 'users.surname as creator_surname');
    }

    private function workItems(int $id)
    {
        return DB::table('local_work_items')
            ->join('tools', 'tools.id', '=', 'local_work_items.tool_id')
            ->select('local_work_items.*', 'tools.name as tool_name', 'tools.code as tool_code', 'tools.asset_type', 'tools.unit')
            ->where('local_work_id', $id)
            ->orderBy('tools.name')
            ->get();
    }
}
