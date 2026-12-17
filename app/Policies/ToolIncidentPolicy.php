<?php

namespace App\Policies;

use App\Models\ToolIncident;
use App\Models\User;

class ToolIncidentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('incidents.manage');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('incidents.manage');
    }

    public function resolve(User $user, ToolIncident $incident): bool
    {
        return $user->hasPermission('incidents.manage');
    }
}
