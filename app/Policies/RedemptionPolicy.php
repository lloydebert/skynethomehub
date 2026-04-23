<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Models\User;
use App\Services\SettingsService;

class RedemptionPolicy
{
    public function __construct(private SettingsService $settings) {}

    public function request(User $actor, Reward $reward, User $target): bool
    {
        if ($actor->role === UserRole::Adult) {
            return true;
        }
        if ($actor->role === UserRole::Kid) {
            $selfOnly = $actor->id === $target->id;
            $allowed = (bool) $this->settings->get('chores.kids_can_request_rewards', true);
            return $selfOnly && $allowed;
        }
        return false;
    }

    public function view(User $user, RewardRedemption $redemption): bool
    {
        if ($user->role === UserRole::Adult) {
            return true;
        }
        if ($user->role === UserRole::Kid) {
            return $redemption->user_id === $user->id;
        }
        return false;
    }

    public function decide(User $user, RewardRedemption $redemption): bool
    {
        return $user->role === UserRole::Adult;
    }

    public function fulfill(User $user, RewardRedemption $redemption): bool
    {
        return $user->role === UserRole::Adult;
    }
}
