<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Reward;
use App\Models\User;

class RewardPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Adult;
    }

    public function update(User $user, Reward $reward): bool
    {
        return $user->role === UserRole::Adult;
    }

    public function delete(User $user, Reward $reward): bool
    {
        return $user->role === UserRole::Adult;
    }
}
