<?php

namespace App\Livewire\Kiosk;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\KioskSession;
use Livewire\Component;

class AvatarStrip extends Component
{
    public ?int $actingId = null;

    public function mount(KioskSession $kiosk): void
    {
        $this->actingId = $kiosk->actingUser()?->id;
    }

    public function select(int $userId, KioskSession $kiosk): void
    {
        $user = User::find($userId);
        if ($user === null || ! $user->role->isHuman()) {
            return;
        }

        $kiosk->setActing($user->id);
        $this->actingId = $user->id;
    }

    public function clear(KioskSession $kiosk): void
    {
        $kiosk->clear();
        $this->actingId = null;
    }

    public function render()
    {
        $users = User::whereIn('role', [UserRole::Adult->value, UserRole::Kid->value])
            ->orderBy('name')
            ->get(['id', 'name', 'avatar_color', 'avatar_emoji']);

        return view('livewire.kiosk.avatar-strip', [
            'users' => $users,
        ]);
    }
}
