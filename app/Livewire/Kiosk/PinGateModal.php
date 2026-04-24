<?php

namespace App\Livewire\Kiosk;

use App\Services\KioskSession;
use Livewire\Attributes\On;
use Livewire\Component;

class PinGateModal extends Component
{
    public bool $visible = false;
    public ?int $userId = null;
    public ?string $action = null;
    public array $payload = [];

    #[On('kiosk:pin-required')]
    public function open(string $action, ?array $payload = null, ?int $userId = null): void
    {
        if ($this->visible) {
            return;
        }
        $this->action = $action;
        $this->payload = $payload ?? [];
        $this->userId = $userId ?? app(KioskSession::class)->actingUser()?->id;
        $this->visible = true;
    }

    #[On('pin.verified')]
    public function onVerified(int $userId): void
    {
        if (! $this->visible || $this->userId !== $userId) {
            return;
        }

        $action = $this->action;
        $payload = $this->payload;
        $verifiedUserId = $this->userId;

        $this->visible = false;
        $this->action = null;
        $this->payload = [];
        $this->userId = null;

        $this->dispatch('kiosk:pin-cleared',
            action: $action,
            payload: $payload,
            userId: $verifiedUserId);
    }

    public function cancel(): void
    {
        $this->visible = false;
        $this->action = null;
        $this->payload = [];
        $this->userId = null;
    }

    public function render()
    {
        return view('livewire.kiosk.pin-gate-modal');
    }
}
