<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class GroceryItemAdded
{
    use Dispatchable;

    public function __construct(
        public readonly int $itemId,
        public readonly string $name,
        public readonly int $addedByUserId,
    ) {}
}
