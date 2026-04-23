<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class EventDeleted
{
    use Dispatchable;

    public function __construct(
        public readonly int $eventId,
    ) {}
}
