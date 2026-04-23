<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class ChoreCompleted
{
    use Dispatchable;

    public function __construct(
        public readonly int $choreId,
        public readonly int $assigneeId,
        public readonly int $completedByUserId,
    ) {}
}
