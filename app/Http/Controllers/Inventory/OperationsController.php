<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\CloseAttentionRequest;
use App\Http\Requests\Inventory\StoreAttentionRequest;
use App\Models\Tool;
use App\Services\Inventory\ExternalAttentionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperationsController extends Controller
{
    public function attentions(Request $r)
    {
        return view('inventory.attentions.index', [
            'attentions' => DB::table('external_attentions')
                ->leftJoin('users', 'users.id', '=', 'external_attentions.created_by')
                ->select('external_attentions.*', 'users.name as creator_name', 'users.surname as creator_surname')
                ->when($r->filled('q'), function ($query) use ($r) {
                    $term = '%'.mb_strtolower(trim((string) $r->query('q'))).'%';
                    $query->where(function ($search) use ($term) {
                        $search->whereLike('external_attentions.location', $term)
                            ->orWhereLike('external_attentions.description', $term)
                            ->orWhereLike('users.name', $term)
                            ->orWhereLike('users.surname', $term);
                    });
                })
                ->latest('external_attentions.started_at')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function createAttentionForm()
    {
        return view('inventory.attentions.create', [
            'tools' => Tool::where('status', 'Disponible')
                ->where('quantity', '>', 0)
                ->whereIn('asset_type', ['herramienta', 'material'])
                ->orderBy('asset_type')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function showAttention(int $id)
    {
        $attention = DB::table('external_attentions')
            ->leftJoin('users', 'users.id', '=', 'external_attentions.created_by')
            ->select('external_attentions.*', 'users.name as creator_name', 'users.surname as creator_surname')
            ->where('external_attentions.id', $id)
            ->firstOrFail();
        $items = $this->attentionItems($id);

        return view('inventory.attentions.show', compact('attention', 'items'));
    }

    public function arrivalAttention(int $id)
    {
        $attention = DB::table('external_attentions')
            ->where('id', $id)
            ->firstOrFail();
        if ($attention->status !== 'En curso') {
            return redirect()->route('inventory.attentions.show', $id)
                ->with('success', 'Esta atención ya fue culminada.');
        }

        $items = $this->attentionItems($id);

        return view('inventory.attentions.arrival', compact('attention', 'items'));
    }

    private function attentionItems(int $id)
    {
        return DB::table('external_attention_items')
            ->join('tools', 'tools.id', '=', 'external_attention_items.tool_id')
            ->select(
                'external_attention_items.*',
                'tools.name as tool_name',
                'tools.code as tool_code',
                'tools.asset_type',
                'tools.unit'
            )
            ->where('external_attention_id', $id)
            ->orderBy('tools.name')
            ->get();
    }

    public function createAttention(StoreAttentionRequest $r, ExternalAttentionService $service)
    {
        $d = $r->validated();
        $id = $service->create($d, (int) $r->user()->id);

        return redirect()->route('inventory.attentions.show', $id)
            ->with('success', 'Atención externa registrada; se descontaron las existencias entregadas.');
    }

    public function closeAttention(CloseAttentionRequest $r, int $id, ExternalAttentionService $service)
    {
        $d = $r->validated();
        $service->close($id, $d);

        return redirect()->route('inventory.attentions.show', $id)
            ->with('success', 'Atención culminada y cantidades verificadas.');
    }
}
