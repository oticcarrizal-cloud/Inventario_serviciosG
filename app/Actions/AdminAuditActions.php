<?php

namespace App\Actions;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AdminAuditActions
{
    public function index(Request $request)
    {
        $logs = AuditLog::with('user')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.mb_strtolower(trim($request->q)).'%';
                $query->where(function ($search) use ($term) {
                    $search->whereLike('action', $term)
                        ->orWhereLike('details', $term);
                });
            })
            ->when($request->filled('user'), fn ($query) => $query->where('user_id', $request->user))
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('inventory.admin.audit', [
            'logs' => $logs,
            'users' => User::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
