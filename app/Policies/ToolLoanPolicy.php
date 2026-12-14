<?php

namespace App\Policies;

use App\Models\ToolLoan;
use App\Models\User;

class ToolLoanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('administrador', 'director', 'asistente');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('administrador', 'director', 'asistente');
    }

    public function receive(User $user, ToolLoan $loan): bool
    {
        return $user->hasRole('administrador', 'director', 'asistente')
            && $loan->returned_at === null;
    }
}
