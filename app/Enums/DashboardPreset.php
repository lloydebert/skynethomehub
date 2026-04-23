<?php

namespace App\Enums;

enum DashboardPreset: string
{
    case KioskDefault = 'kiosk_default';
    case PersonalDefault = 'personal_default';
    case TabletDefault = 'tablet_default';
    case Custom = 'custom';

    public static function forKind(DeviceKind $kind): self
    {
        return match ($kind) {
            DeviceKind::Kiosk => self::KioskDefault,
            DeviceKind::Personal => self::PersonalDefault,
            DeviceKind::TabletPersonal => self::TabletDefault,
        };
    }
}
