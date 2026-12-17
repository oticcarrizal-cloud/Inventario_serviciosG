<?php

namespace App\Actions;

use App\Http\Requests\Inventory\StoreRoleRequest;
use App\Http\Requests\Inventory\UpdateRoleRequest;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminRoleActions
{
    public function index()
    {
        return view('inventory.admin.roles', [
            'roles' => Role::with('permissions')
                ->withCount('users')
                ->orderBy('name')
                ->get(),
            'permissionsByCategory' => Permission::orderBy('category')->orderBy('name')->get()->groupBy('category'),
        ]);
    }

    public function store(StoreRoleRequest $request)
    {
        $data = $request->validated();
        $role = DB::transaction(function () use ($data) {
            $role = Role::create([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'is_system' => false,
            ]);
            $role->permissions()->sync($this->permissionIds($data['permissions'] ?? []));

            return $role;
        });

        AuditLog::record('Rol creado', $role->name.' · '.$role->slug);

        return back()->with('success', 'Rol creado.');
    }

    public function update(UpdateRoleRequest $request, Role $role)
    {
        $data = $request->validated();
        $permissionSlugs = $data['permissions'] ?? [];
        $this->ensureRoleManagerRemains($role, $permissionSlugs);

        DB::transaction(function () use ($data, $permissionSlugs, $role) {
            $role->update(['name' => $data['name']]);
            $role->permissions()->sync($this->permissionIds($permissionSlugs));
        });

        AuditLog::record('Rol actualizado', $role->name.' · permisos: '.count($permissionSlugs));

        return back()->with('success', 'Rol actualizado.');
    }

    public function delete(Role $role)
    {
        if ($role->is_system) {
            throw ValidationException::withMessages([
                'role' => 'Los roles del sistema no se pueden eliminar.',
            ]);
        }

        if ($role->users()->exists()) {
            throw ValidationException::withMessages([
                'role' => 'No se puede eliminar un rol que está asignado a usuarios.',
            ]);
        }

        $name = $role->name;
        $role->delete();
        AuditLog::record('Rol eliminado', $name);

        return back()->with('success', 'Rol eliminado.');
    }

    private function permissionIds(array $slugs): array
    {
        return Permission::whereIn('slug', $slugs)->pluck('id')->all();
    }

    private function ensureRoleManagerRemains(Role $role, array $permissionSlugs): void
    {
        if ($role->is_system
            && $role->permissions()->where('slug', 'roles.manage')->exists()
            && ! in_array('roles.manage', $permissionSlugs, true)) {
            throw ValidationException::withMessages([
                'permissions' => 'Este rol del sistema debe conservar el permiso para administrar roles.',
            ]);
        }

        if (! $role->permissions()->where('slug', 'roles.manage')->exists()
            || in_array('roles.manage', $permissionSlugs, true)
            || ! $role->users()->where('is_active', true)->exists()) {
            return;
        }

        $anotherActiveManager = Role::where('id', '<>', $role->id)
            ->whereHas('permissions', fn ($query) => $query->where('slug', 'roles.manage'))
            ->whereHas('users', fn ($query) => $query->where('is_active', true))
            ->exists();

        if (! $anotherActiveManager) {
            throw ValidationException::withMessages([
                'permissions' => 'Debe quedar al menos un usuario activo con permiso para administrar roles.',
            ]);
        }
    }
}
