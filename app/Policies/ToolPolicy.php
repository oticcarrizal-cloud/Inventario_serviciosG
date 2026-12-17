<?php

namespace App\Policies;

use App\Models\Tool;
use App\Models\User;

class ToolPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('tools.manage');
    }

    public function view(User $user, Tool $tool): bool
    {
        return $user->hasPermission('tools.manage');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('tools.manage');
    }

    public function update(User $user, Tool $tool): bool
    {
        return $user->hasPermission('tools.manage');
    }
}
