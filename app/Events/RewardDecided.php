<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class RewardDecided
{
    use Dispatchable;

    public function __construct(
        public readonly int $redemptionId,
        public readonly string $decision, // 'approved' | 'denied'
        public readonly int $decidedByUserId,
    ) {}
}
