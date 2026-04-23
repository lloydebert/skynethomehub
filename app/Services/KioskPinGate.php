<?php

namespace App\Services;

use App\Enums\DeviceKind;
use App\Enums\UserRole;
use App\Exceptions\PinRequiredException;
use App\Models\Device;

class KioskPinGate
{
    public function __construct(
        private KioskSession $session,
        private SettingsService $settings,
    ) {}

    public function ensure(string $actionKey): void
    {
        $request = request();

        /** @var Device|null $device */
        $device = $request->attributes->get('skynet_device');
        if (! $device instanceof Device || $device->kind !== DeviceKind::Kiosk) {
            return;
        }

        $actor = $request->attributes->get('acting_user');
        if ($actor === null || $actor->role !== UserRole::Kid) {
            return;
        }

        if (! (bool) $this->settings->get('kiosk.require_pin_for_sensitive_actions', true)) {
            return;
        }

        if ($actor->pin === null) {
            return;
        }

        if ($this->session->hasRecentPinVerification($actor->id)) {
            return;
        }

        throw new PinRequiredException($actionKey);
    }
}
