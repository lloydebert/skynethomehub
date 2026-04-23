<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class RewardRequested
{
    use Dispatchable;

    public function __construct(
        public readonly int $redemptionId,
        public readonly int $userId,
        public readonly int $rewardId,
    ) {}
}
