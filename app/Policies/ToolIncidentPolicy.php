<?php

namespace App\Policies;

use App\Models\ToolIncident;
use App\Models\User;

class ToolIncidentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('administrador', 'director', 'asistente');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('administrador', 'director', 'asistente');
    }

    public function resolve(User $user, ToolIncident $incident): bool
    {
        return $user->hasRole('administrador', 'director', 'asistente');
    }
}
