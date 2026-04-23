<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class LedgerPolicy
{
    public function adjust(User $actor, User $target): bool
    {
        return $actor->role === UserRole::Adult;
    }
}
