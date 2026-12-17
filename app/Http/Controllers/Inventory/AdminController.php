<?php

namespace App\Http\Controllers\Inventory;

use App\Actions\AdminAuditActions;
use App\Actions\AdminCatalogActions;
use App\Actions\AdminRoleActions;
use App\Actions\AdminUserActions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreAdminCatalogRequest;
use App\Http\Requests\Inventory\StoreAdminUserRequest;
use App\Http\Requests\Inventory\StoreAssistantRequest;
use App\Http\Requests\Inventory\StoreRoleRequest;
use App\Http\Requests\Inventory\ToggleAdminCatalogRequest;
use App\Http\Requests\Inventory\UpdateAdminUserRequest;
use App\Http\Requests\Inventory\UpdateRoleRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function users(AdminUserActions $actions)
    {
        return $actions->users();
    }

    public function saveUser(StoreAdminUserRequest $request, AdminUserActions $actions)
    {
        return $actions->saveUser($request);
    }

    public function updateUser(UpdateAdminUserRequest $request, User $user, AdminUserActions $actions)
    {
        return $actions->updateUser($request, $user);
    }

    public function roles(AdminRoleActions $actions)
    {
        return $actions->index();
    }

    public function saveRole(StoreRoleRequest $request, AdminRoleActions $actions)
    {
        return $actions->store($request);
    }

    public function updateRole(UpdateRoleRequest $request, Role $role, AdminRoleActions $actions)
    {
        return $actions->update($request, $role);
    }

    public function deleteRole(Role $role, AdminRoleActions $actions)
    {
        return $actions->delete($role);
    }

    public function createAssistant(AdminUserActions $actions)
    {
        return $actions->createAssistant();
    }

    public function directorCreateAssistant(StoreAssistantRequest $request, AdminUserActions $actions)
    {
        return $actions->directorCreateAssistant($request);
    }

    public function catalogStore(StoreAdminCatalogRequest $request, string $type, AdminCatalogActions $actions)
    {
        return $actions->store($request, $type);
    }

    public function catalogToggle(ToggleAdminCatalogRequest $request, string $type, int $id, AdminCatalogActions $actions)
    {
        return $actions->toggle($request, $type, $id);
    }

    public function audit(Request $request, AdminAuditActions $actions)
    {
        return $actions->index($request);
    }
}
