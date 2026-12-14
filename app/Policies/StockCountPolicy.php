<?php

namespace App\Policies;

use App\Models\StockCount;
use App\Models\User;

class StockCountPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('administrador', 'asistente');
    }

    public function view(User $user, StockCount $count): bool
    {
        return $user->hasRole('administrador', 'asistente');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('administrador', 'asistente');
    }

    public function update(User $user, StockCount $count): bool
    {
        return $user->hasRole('administrador', 'asistente')
            && $count->status === 'En curso';
    }
}
