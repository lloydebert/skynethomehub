<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\GroceryItem;
use App\Models\User;
use App\Services\SettingsService;

class GroceryItemPolicy
{
    public function __construct(private SettingsService $settings) {}

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        if ($user->role === UserRole::Adult) {
            return true;
        }

        if ($user->role === UserRole::Kid) {
            return (bool) $this->settings->get('grocery.kids_can_add', true);
        }

        return false;
    }

    public function complete(User $user, GroceryItem $item): bool
    {
        return $user->role->isHuman();
    }

    public function reopen(User $user, GroceryItem $item): bool
    {
        return $user->role->isHuman();
    }
}
