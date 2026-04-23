<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ChoreTemplate;
use App\Models\User;

class ChoreTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Adult;
    }

    public function update(User $user, ChoreTemplate $template): bool
    {
        return $user->role === UserRole::Adult;
    }

    public function delete(User $user, ChoreTemplate $template): bool
    {
        return $user->role === UserRole::Adult;
    }
}
