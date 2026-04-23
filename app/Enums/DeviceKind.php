<?php

namespace App\Enums;

enum DeviceKind: string
{
    case Kiosk = 'kiosk';
    case Personal = 'personal';
    case TabletPersonal = 'tablet_personal';

    public function isKiosk(): bool
    {
        return $this === self::Kiosk;
    }

    public function requiresOwner(): bool
    {
        return $this !== self::Kiosk;
    }
}
