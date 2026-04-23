<?php

namespace App\Enums;

enum CadenceType: string
{
    case Daily = 'daily';
    case Weekdays = 'weekdays';
    case Weekly = 'weekly';
    case EveryNDays = 'every_n_days';
}
