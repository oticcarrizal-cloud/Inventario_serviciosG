<?php

namespace App\Policies;

use App\Models\Tool;
use App\Models\User;

class ToolPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('administrador', 'director', 'asistente');
    }

    public function view(User $user, Tool $tool): bool
    {
        return $user->hasRole('administrador', 'director', 'asistente');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('administrador', 'director', 'asistente');
    }

    public function update(User $user, Tool $tool): bool
    {
        return $user->hasRole('administrador', 'director', 'asistente');
    }
}
