<?php

namespace App\Policies;

use App\Models\ToolLoan;
use App\Models\User;

class ToolLoanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('loans.manage');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('loans.manage');
    }

    public function receive(User $user, ToolLoan $loan): bool
    {
        return $user->hasPermission('loans.manage')
            && $loan->returned_at === null;
    }
}
