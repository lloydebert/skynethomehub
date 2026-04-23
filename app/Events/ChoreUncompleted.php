<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class ChoreUncompleted
{
    use Dispatchable;

    public function __construct(
        public readonly int $choreId,
        public readonly int $assigneeId,
        public readonly int $uncompletedByUserId,
    ) {}
}
