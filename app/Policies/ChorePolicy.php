<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Chore;
use App\Models\User;

class ChorePolicy
{
    public function view(User $user, Chore $chore): bool
    {
        return $user->role->isHuman();
    }

    public function viewAny(User $user): bool
    {
        return $user->role->isHuman();
    }

    public function complete(User $user, Chore $chore): bool
    {
        if ($chore->completed_at !== null) {
            return false;
        }
        if ($user->role === UserRole::Adult) {
            return true;
        }
        return $user->id === $chore->assigned_user_id;
    }

    public function uncomplete(User $user, Chore $chore): bool
    {
        if ($chore->completed_at === null) {
            return false;
        }
        if ($user->role === UserRole::Adult) {
            return true;
        }
        if ($user->id === $chore->assigned_user_id) {
            return $chore->completed_at->gte(now()->subMinutes(5));
        }
        return false;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Adult;
    }
}
