<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;

class KioskSession
{
    private const SESSION_KEY_USER = 'skynet.kiosk.acting_user_id';
    private const SESSION_KEY_TIME = 'skynet.kiosk.acting_set_at';
    private const SESSION_KEY_PIN_USER = 'skynet.kiosk.pin_verified_user_id';
    private const SESSION_KEY_PIN_TIME = 'skynet.kiosk.pin_verified_at';

    public function __construct(private SettingsService $settings) {}

    public function actingUser(): ?User
    {
        $userId = session()->get(self::SESSION_KEY_USER);
        $setAt  = session()->get(self::SESSION_KEY_TIME);

        if ($userId === null || $setAt === null) {
            return null;
        }

        if ($this->isExpired($setAt)) {
            $this->clear();
            return null;
        }

        $user = User::find($userId);
        if ($user === null || ! $user->role->isHuman()) {
            $this->clear();
            return null;
        }

        return $user;
    }

    public function setActing(int $userId): void
    {
        session()->put(self::SESSION_KEY_USER, $userId);
        session()->put(self::SESSION_KEY_TIME, now()->timestamp);
    }

    public function touch(): void
    {
        if (session()->has(self::SESSION_KEY_USER)) {
            session()->put(self::SESSION_KEY_TIME, now()->timestamp);
        }
    }

    public function clear(): void
    {
        session()->forget([
            self::SESSION_KEY_USER, self::SESSION_KEY_TIME,
            self::SESSION_KEY_PIN_USER, self::SESSION_KEY_PIN_TIME,
        ]);
    }

    public function markPinVerified(int $userId): void
    {
        session()->put(self::SESSION_KEY_PIN_USER, $userId);
        session()->put(self::SESSION_KEY_PIN_TIME, now()->timestamp);
    }

    public function hasRecentPinVerification(int $userId): bool
    {
        $vUser = session()->get(self::SESSION_KEY_PIN_USER);
        $vAt = session()->get(self::SESSION_KEY_PIN_TIME);

        if ($vUser !== $userId || $vAt === null) {
            return false;
        }

        $window = (int) config('skynet.kiosk.pin_reverify_seconds', 30);
        return (now()->timestamp - (int) $vAt) <= $window;
    }

    private function isExpired(int $setAtTs): bool
    {
        $timeoutSeconds = (int) $this->settings->get(
            'kiosk.acting_user_idle_timeout_seconds',
            config('skynet.kiosk.acting_user_idle_timeout_seconds', 300),
        );

        return now()->timestamp - $setAtTs > $timeoutSeconds;
    }
}
