<?php

namespace App\Enums;

enum UserRole: string
{
    case Adult = 'adult';
    case Kid = 'kid';
    case System = 'system';

    public function canAuthenticate(): bool
    {
        return $this === self::Adult;
    }

    public function isHuman(): bool
    {
        return $this === self::Adult || $this === self::Kid;
    }
}
