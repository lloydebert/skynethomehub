<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class EventCreated
{
    use Dispatchable;

    public function __construct(
        public readonly int $eventId,
        public readonly int $createdByUserId,
    ) {}
}
