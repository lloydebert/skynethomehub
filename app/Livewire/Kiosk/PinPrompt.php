<?php

namespace App\Livewire\Kiosk;

use App\Models\User;
use App\Services\KioskSession;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class PinPrompt extends Component
{
    public int $userId;
    public string $pin = '';

    public function mount(int $userId): void
    {
        $this->userId = $userId;
    }

    public function verify(): void
    {
        $this->validate([
            'pin' => ['required', 'digits:4'],
        ]);

        if ($this->isLockedOut()) {
            $this->addError('pin', 'Too many wrong attempts — try again in a few minutes.');
            return;
        }

        $user = User::find($this->userId);
        if ($user === null || $user->pin === null || ! $user->verifyPin($this->pin)) {
            $this->recordFailure();
            $this->addError('pin', 'Incorrect PIN.');
            return;
        }

        $this->resetFailures();
        app(KioskSession::class)->markPinVerified($user->id);
        $this->dispatch('pin.verified', userId: $user->id);
        $this->pin = '';
    }

    public function render()
    {
        return view('livewire.kiosk.pin-prompt');
    }

    private function cacheKey(): string
    {
        return "pin_failures_user:{$this->userId}";
    }

    private function isLockedOut(): bool
    {
        $threshold = (int) config('skynet.kiosk.pin_lockout_threshold', 5);
        return (int) Cache::get($this->cacheKey(), 0) >= $threshold;
    }

    private function recordFailure(): void
    {
        $minutes = (int) config('skynet.kiosk.pin_lockout_minutes', 5);
        Cache::put(
            $this->cacheKey(),
            ((int) Cache::get($this->cacheKey(), 0)) + 1,
            now()->addMinutes($minutes),
        );
    }

    private function resetFailures(): void
    {
        Cache::forget($this->cacheKey());
    }
}
