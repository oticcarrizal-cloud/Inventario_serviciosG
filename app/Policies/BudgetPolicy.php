<?php

namespace App\Policies;

use App\Models\Budget;
use App\Models\User;

class BudgetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('administrador', 'director');
    }

    public function view(User $user, Budget $budget): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ?Budget $budget = null): bool
    {
        return $this->viewAny($user);
    }
}
