<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class PointsAdjusted
{
    use Dispatchable;

    public function __construct(
        public readonly int $userId,
        public readonly int $delta,
        public readonly string $note,
        public readonly int $adjustedByUserId,
    ) {}
}
