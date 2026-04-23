<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class GroceryItemCompleted
{
    use Dispatchable;

    public function __construct(
        public readonly int $itemId,
        public readonly int $completedByUserId,
    ) {}
}
