<?php

namespace App\Enums;

enum LedgerReason: string
{
    case ChoreCompleted = 'chore_completed';
    case ChoreUncompleted = 'chore_uncompleted';
    case RewardRedeemed = 'reward_redeemed';
    case Adjustment = 'adjustment';
}
