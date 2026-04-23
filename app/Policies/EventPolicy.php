<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;
use App\Services\SettingsService;

class EventPolicy
{
    public function __construct(private SettingsService $settings) {}

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Event $event): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        if ($user->role === UserRole::Adult) {
            return true;
        }
        if ($user->role === UserRole::Kid) {
            return (bool) $this->settings->get('calendar.kids_can_create_events', false);
        }
        return false;
    }

    public function update(User $user, Event $event): bool
    {
        if ($user->role === UserRole::Adult) {
            return true;
        }
        if ($user->role === UserRole::Kid) {
            return $event->created_by_user_id === $user->id;
        }
        return false;
    }

    public function delete(User $user, Event $event): bool
    {
        return $this->update($user, $event);
    }
}
