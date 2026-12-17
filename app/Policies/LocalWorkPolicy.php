<?php

namespace App\Policies;

use App\Models\LocalWork;
use App\Models\User;

class LocalWorkPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('local_works.manage');
    }

    public function view(User $user, LocalWork $work): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function complete(User $user, LocalWork $work): bool
    {
        return $this->viewAny($user) && $work->status === 'En curso';
    }
}
