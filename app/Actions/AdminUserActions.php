<?php

namespace App\Actions;

use App\Http\Requests\Inventory\StoreAdminUserRequest;
use App\Http\Requests\Inventory\StoreAssistantRequest;
use App\Http\Requests\Inventory\UpdateAdminUserRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\AdminAlerts;
use Illuminate\Support\Facades\DB;

class AdminUserActions
{
    public function users()
    {
        $onlineIds = DB::table('active_sessions')
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', now()->subMinutes(5)->timestamp)
            ->pluck('user_id')->map(fn ($id) => (int) $id)->unique()->all();

        return view('inventory.admin.users', [
            'users' => User::orderByDesc('is_active')->orderBy('name')->paginate(20),
            'onlineUserIds' => $onlineIds,
        ]);
    }

    public function saveUser(StoreAdminUserRequest $request)
    {
        $data = $request->validated();

        $data['username'] = strtolower($data['username']);
        $user = User::create($data + ['is_active' => true]);
        AuditLog::record('Usuario creado', $user->username.' · '.$user->role);
        AdminAlerts::notify(
            'Usuario creado',
            $user->username.' · rol: '.$user->role.'.',
            route('inventory.admin.users'),
            auth()->id()
        );

        return back()->with('success', 'Usuario creado.');
    }

    public function updateUser(UpdateAdminUserRequest $request, User $user)
    {
        $data = $request->validated();

        $previousRole = $user->role;
        $previousActive = (bool) $user->is_active;
        if ($user->id === auth()->id()) {
            $data['role'] = $user->role;
            $data['is_active'] = true;
        }

        $data['username'] = strtolower($data['username']);
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->fill($data)->save();
        AuditLog::record('Usuario actualizado', $user->username.' · '.$user->role.' · '.($user->is_active ? 'Activo' : 'Deshabilitado').(isset($data['password']) ? ' · clave cambiada' : ''));
        if ($previousRole !== $user->role || $previousActive !== (bool) $user->is_active) {
            $change = $previousActive !== (bool) $user->is_active
                ? ($user->is_active ? 'acceso reactivado' : 'acceso deshabilitado')
                : 'rol cambiado de '.$previousRole.' a '.$user->role;
            AdminAlerts::notify(
                'Cambio de rol o acceso de usuario',
                $user->username.' · '.$change.'.',
                route('inventory.admin.users'),
                auth()->id()
            );
        }

        return back()->with('success', 'Usuario actualizado.');
    }

    public function createAssistant()
    {
        return view('inventory.admin.assistants.create');
    }

    public function directorCreateAssistant(StoreAssistantRequest $request)
    {
        $data = $request->validated();
        $data['username'] = strtolower($data['username']);
        $assistant = User::create($data + ['role' => 'asistente', 'is_active' => true]);
        AuditLog::record('Asistente creado por Dirección', $data['username']);
        AdminAlerts::notify(
            'Nueva asistente registrada',
            $assistant->username.' fue creada por Dirección.',
            route('inventory.admin.users')
        );

        return back()->with('success', 'Asistente registrado correctamente.');
    }
}
