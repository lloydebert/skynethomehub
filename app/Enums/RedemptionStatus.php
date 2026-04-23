<?php

namespace App\Enums;

enum RedemptionStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Denied = 'denied';
    case Fulfilled = 'fulfilled';
}
