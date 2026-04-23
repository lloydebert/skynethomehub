<?php

namespace App\Events;

use Carbon\CarbonInterface;
use Illuminate\Foundation\Events\Dispatchable;

final class ChoreAdded
{
    use Dispatchable;

    public function __construct(
        public readonly int $choreId,
        public readonly int $assigneeId,
        public readonly CarbonInterface $dueAt,
        public readonly string $source, // 'template' | 'ad_hoc'
    ) {}
}
