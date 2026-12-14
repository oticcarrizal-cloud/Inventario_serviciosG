<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Warehouse;

class WarehousePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('administrador', 'director', 'asistente');
    }

    public function view(User $user, Warehouse $warehouse): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('administrador', 'director');
    }

    public function update(User $user, Warehouse $warehouse): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Warehouse $warehouse): bool
    {
        return $this->create($user);
    }
}
