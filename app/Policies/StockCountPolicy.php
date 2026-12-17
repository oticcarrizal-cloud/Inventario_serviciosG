<?php

namespace App\Policies;

use App\Models\StockCount;
use App\Models\User;

class StockCountPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('counts.manage');
    }

    public function view(User $user, StockCount $count): bool
    {
        return $user->hasPermission('counts.manage');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('counts.manage');
    }

    public function update(User $user, StockCount $count): bool
    {
        return $user->hasPermission('counts.manage')
            && $count->status === 'En curso';
    }
}
