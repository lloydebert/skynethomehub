<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class RewardFulfilled
{
    use Dispatchable;

    public function __construct(
        public readonly int $redemptionId,
        public readonly int $userId,
        public readonly int $decidedByUserId,
    ) {}
}
